<?php

namespace App\Services\Monitoring;

/**
 * نتيجة فحص واحد لجهاز، تعيدها السواقات (Drivers) ويطبّقها PollDeviceJob.
 * السواقات تعيد عدادات خام (octets) والـ Job هو من يحسب السرعة بالـ bps.
 */
final class PollResult
{
    public function __construct(
        public readonly bool $online,
        public readonly ?float $pingMs = null,
        public readonly ?float $packetLoss = null,
        public readonly ?float $cpuUsage = null,
        public readonly ?float $memoryUsage = null,
        public readonly ?int $uptimeSeconds = null,
        public readonly ?int $rxOctets = null,
        public readonly ?int $txOctets = null,
        public readonly int $counterBits = 64,
        public readonly ?string $interfaceName = null,
        public readonly ?bool $interfaceUp = null,
        public readonly ?string $error = null,
    ) {
    }

    public static function failed(string $error, ?float $packetLoss = null): self
    {
        return new self(online: false, packetLoss: $packetLoss, error: $error);
    }
}
