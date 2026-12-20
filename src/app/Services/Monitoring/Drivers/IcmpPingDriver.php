<?php

namespace App\Services\Monitoring\Drivers;

use App\Models\Device;
use App\Services\Monitoring\Pinger;
use App\Services\Monitoring\PollResult;

/** icmp_ping: التوفر (Online/Offline) وزمن الاستجابة ونسبة فقدان الحزم. */
final class IcmpPingDriver implements PollDriver
{
    public function poll(Device $device): PollResult
    {
        $probe = Pinger::probe(
            $device->ip_address,
            (int) config('monitoring.ping.count', 3),
            (int) config('monitoring.ping.timeout', 1),
        );

        if ($probe['error'] !== null) {
            return PollResult::failed($probe['error']);
        }

        return new PollResult(
            online: $probe['online'],
            pingMs: $probe['avg_ms'],
            packetLoss: $probe['loss'],
            error: $probe['online'] ? null : 'لا يوجد رد على ping',
        );
    }
}
