<?php

namespace App\Jobs;

use App\Models\Device;
use App\Models\DeviceTrafficLog;
use App\Services\Monitoring\DriverFactory;
use App\Services\Monitoring\OutageTracker;
use App\Services\Monitoring\Pinger;
use App\Services\Monitoring\RateCalculator;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * يفحص جهازاً واحداً. كل جهاز مهمة مستقلة، فتعمل الأجهزة بالتوازي
 * بعدد الـ workers، ولا يتأخر الفحص بسبب جهاز بطيء أو غير متصل.
 */
class PollDeviceJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;
    public int $timeout = 90;

    /** يمنع تكرار مهمة نفس الجهاز إن كانت السابقة لم تنتهِ. */
    public int $uniqueFor = 120;

    public function __construct(public int $deviceId)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->deviceId;
    }

    public function handle(): void
    {
        $device = Device::find($this->deviceId);

        if (! $device) {
            return;
        }

        $now = now();
        $result = DriverFactory::for($device)->poll($device);

        $online  = $result->online;
        $pingMs  = $result->pingMs;
        $loss    = $result->packetLoss;
        $reachableOnly = false;

        // أجهزة API/SNMP/TCP: نقيس ping كذلك (زمن الاستجابة)، وإن فشل البروتوكول
        // وبقي الجهاز يردّ على ping فهو "يعمل لكن الخدمة متعطلة" => Warning
        if ($device->protocol !== 'icmp_ping' && $pingMs === null) {
            $probe = Pinger::probe($device->ip_address, 2, (int) config('monitoring.ping.timeout', 1));

            if ($probe['error'] === null) {
                $pingMs = $probe['avg_ms'];
                $loss   = $probe['loss'];
                $reachableOnly = ! $online && $probe['online'];
            }
        }

        // ---- السرعة من فرق عدّادات البايتات ----
        $rxBps = 0;
        $txBps = 0;

        if ($online && $result->rxOctets !== null && $result->txOctets !== null) {
            $elapsed = $device->counters_at ? abs($device->counters_at->diffInSeconds($now)) : 0;

            $rxBps = RateCalculator::bitsPerSecond($device->last_rx_octets, $result->rxOctets, $elapsed, $result->counterBits) ?? 0;
            $txBps = RateCalculator::bitsPerSecond($device->last_tx_octets, $result->txOctets, $elapsed, $result->counterBits) ?? 0;

            $device->last_rx_octets = $result->rxOctets;
            $device->last_tx_octets = $result->txOctets;
            $device->counters_at    = $now;
        }

        // ---- الحالة ----
        $previousStatus = $device->status;

        if ($online) {
            $device->consecutive_failures = 0;
            $device->last_seen_at = $now;
            $status = $this->healthyStatus($result, $loss);
        } elseif ($reachableOnly) {
            $device->consecutive_failures = 0;
            $device->last_seen_at = $now;
            $status = 'warning';
        } else {
            $device->consecutive_failures = min(255, $device->consecutive_failures + 1);
            $status = $device->consecutive_failures >= (int) config('monitoring.failures_before_offline', 3)
                ? 'offline'
                : 'warning';
        }

        // وضع الصيانة يدوي: نسجّل البيانات لكن لا نغيّر الحالة
        if ($previousStatus === 'maintenance') {
            $status = 'maintenance';
        }

        $device->forceFill([
            'status'         => $status,
            'last_polled_at' => $now,
            'last_ping_ms'   => $pingMs,
            'cpu_usage'      => $online ? $result->cpuUsage : null,
            'memory_usage'   => $online ? $result->memoryUsage : null,
            'uptime'         => $online ? $result->uptimeSeconds : null,
            'current_rx_bps' => $online ? $rxBps : 0,
            'current_tx_bps' => $online ? $txBps : 0,
        ])->save();

        // سجل التوقف + تنبيه الانقطاع/الرجوع
        OutageTracker::record($device, $status, $now);

        DeviceTrafficLog::create([
            'device_id'      => $device->id,
            'interface_name' => $result->interfaceName ?? $device->monitored_interface,
            'rx_bps'         => $online ? $rxBps : 0,
            'tx_bps'         => $online ? $txBps : 0,
            'ping_ms'        => $pingMs,
            'packet_loss'    => $loss,
            'recorded_at'    => $now,
        ]);

        if (! $online && $result->error) {
            Log::info("فحص الجهاز #{$device->id} ({$device->name}) فشل: {$result->error}");
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error("PollDeviceJob للجهاز #{$this->deviceId} تعطلت: {$exception->getMessage()}");
    }

    /** الجهاز يردّ: online، أو warning عند تجاوز الحدود أو سقوط المنفذ المراقَب. */
    private function healthyStatus($result, ?float $loss): string
    {
        $limits = config('monitoring.thresholds');

        if ($result->interfaceUp === false) {
            return 'warning';
        }

        if ($result->cpuUsage !== null && $result->cpuUsage >= $limits['cpu']) {
            return 'warning';
        }

        if ($result->memoryUsage !== null && $result->memoryUsage >= $limits['memory']) {
            return 'warning';
        }

        if ($loss !== null && $loss >= $limits['packet_loss']) {
            return 'warning';
        }

        return 'online';
    }
}
