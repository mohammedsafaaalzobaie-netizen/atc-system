<?php

namespace App\Services\Monitoring;

use App\Models\Device;
use App\Services\Monitoring\Drivers\IcmpPingDriver;
use App\Services\Monitoring\Drivers\MikrotikApiDriver;
use App\Services\Monitoring\Drivers\PollDriver;
use App\Services\Monitoring\Drivers\SnmpDriver;
use App\Services\Monitoring\Drivers\TcpPortDriver;

final class DriverFactory
{
    public static function for(Device $device): PollDriver
    {
        return match ($device->protocol) {
            'mikrotik_api'                     => new MikrotikApiDriver(),
            'snmp_v1', 'snmp_v2c', 'snmp_v3'   => new SnmpDriver(),
            'ssh', 'rest_api'                  => new TcpPortDriver(),
            default                            => new IcmpPingDriver(),
        };
    }
}
