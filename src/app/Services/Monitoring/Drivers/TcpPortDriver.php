<?php

namespace App\Services\Monitoring\Drivers;

use App\Models\Device;
use App\Services\Monitoring\PollResult;

/**
 * ssh و rest_api: فحص توفر المنفذ فقط (مفتوح أم لا) وزمن الاتصال.
 * نقطة التوسعة لاحقاً: استبداله بسائق يجلب المقاييس الكاملة.
 */
final class TcpPortDriver implements PollDriver
{
    public function poll(Device $device): PollResult
    {
        $port = $device->protocol === 'ssh' ? (int) $device->ssh_port : (int) $device->web_port;
        $host = str_contains($device->ip_address, ':') ? "[{$device->ip_address}]" : $device->ip_address;

        $errno = 0;
        $errstr = '';
        $start = microtime(true);

        $socket = @fsockopen($host, $port, $errno, $errstr, (float) config('monitoring.tcp_timeout', 3));

        if ($socket === false) {
            return PollResult::failed("تعذّر الاتصال بالمنفذ {$port}: {$errstr}");
        }

        fclose($socket);

        return new PollResult(
            online: true,
            pingMs: round((microtime(true) - $start) * 1000, 2),
        );
    }
}
