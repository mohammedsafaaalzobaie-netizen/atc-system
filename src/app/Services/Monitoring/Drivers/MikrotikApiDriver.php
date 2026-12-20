<?php

namespace App\Services\Monitoring\Drivers;

use App\Models\Device;
use App\Services\Monitoring\PollResult;
use Illuminate\Support\Str;
use RouterOS\Client;
use RouterOS\Query;
use Throwable;

/**
 * mikrotik_api: يتصل بـ RouterOS API فيجلب الموارد (CPU/ذاكرة/uptime)
 * وعدّادات المنفذ المحدد (rx-byte / tx-byte). السرعة تُحسب لاحقاً في PollDeviceJob.
 */
final class MikrotikApiDriver implements PollDriver
{
    public function poll(Device $device): PollResult
    {
        if (! class_exists(Client::class)) {
            return PollResult::failed('حزمة evilfreelancer/routeros-api-php غير مثبتة');
        }

        try {
            $timeout = (int) config('monitoring.mikrotik.timeout', 5);

            $client = new Client([
                'host'           => $device->ip_address,
                'user'           => (string) $device->username,
                'pass'           => (string) $device->password,
                'port'           => (int) $device->api_port,
                'ssl'            => (bool) $device->use_ssl,
                'timeout'        => $timeout,
                'socket_timeout' => $timeout,
                'attempts'       => 1,
            ]);

            $resource = $client->query(new Query('/system/resource/print'))->read()[0] ?? [];

            $cpu = isset($resource['cpu-load']) ? (float) $resource['cpu-load'] : null;

            $memory = null;
            $totalMemory = (float) ($resource['total-memory'] ?? 0);
            if ($totalMemory > 0) {
                $freeMemory = (float) ($resource['free-memory'] ?? 0);
                $memory = round((($totalMemory - $freeMemory) / $totalMemory) * 100, 2);
            }

            $rx = null;
            $tx = null;
            $interfaceUp = null;
            $interfaceName = $device->monitored_interface ?: null;

            if ($interfaceName) {
                $query = (new Query('/interface/print'))->where('name', $interfaceName);
                $row = $client->query($query)->read()[0] ?? null;

                if ($row) {
                    $rx = isset($row['rx-byte']) ? (int) $row['rx-byte'] : null;
                    $tx = isset($row['tx-byte']) ? (int) $row['tx-byte'] : null;

                    if (isset($row['running'])) {
                        $interfaceUp = $row['running'] === 'true';
                    }
                }
            }

            return new PollResult(
                online: true,
                cpuUsage: $cpu,
                memoryUsage: $memory,
                uptimeSeconds: $this->parseUptime($resource['uptime'] ?? null),
                rxOctets: $rx,
                txOctets: $tx,
                counterBits: 64,
                interfaceName: $interfaceName,
                interfaceUp: $interfaceUp,
            );
        } catch (Throwable $e) {
            return PollResult::failed(Str::limit($e->getMessage(), 200));
        }
    }

    /** يحوّل مثل "1w2d3h4m5s" إلى ثوانٍ. */
    private function parseUptime(?string $value): ?int
    {
        if (! $value) {
            return null;
        }

        preg_match_all('/(\d+)([wdhms])/', $value, $matches, PREG_SET_ORDER);

        $units = ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1];
        $total = 0;

        foreach ($matches as $match) {
            $total += (int) $match[1] * $units[$match[2]];
        }

        return $total;
    }
}
