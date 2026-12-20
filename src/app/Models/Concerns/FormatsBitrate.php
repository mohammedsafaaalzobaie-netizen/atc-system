<?php

namespace App\Models\Concerns;

/**
 * تحويل السرعات من bits/sec إلى وحدة مقروءة (Kbps / Mbps / Gbps).
 * القاعدة: 1 Kbps = 1000 bps (وحدات الشبكات عشرية وليست ثنائية).
 */
trait FormatsBitrate
{
    public static function formatBps(?int $bps, int $precision = 2): string
    {
        $bps = max(0, (int) $bps);

        return match (true) {
            $bps >= 1_000_000_000 => round($bps / 1_000_000_000, $precision) . ' Gbps',
            $bps >= 1_000_000     => round($bps / 1_000_000, $precision) . ' Mbps',
            $bps >= 1_000         => round($bps / 1_000, $precision) . ' Kbps',
            default               => $bps . ' bps',
        };
    }

    public static function bpsToMbps(?int $bps, int $precision = 2): float
    {
        return round(max(0, (int) $bps) / 1_000_000, $precision);
    }
}
