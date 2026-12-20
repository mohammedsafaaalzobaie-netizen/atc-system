<?php

namespace App\Services\Monitoring;

final class RateCalculator
{
    /**
     * يحوّل الفرق بين قراءتين لعدّاد بايتات إلى bits/sec.
     * يعيد null عندما لا يمكن الحساب (أول قراءة، أو إعادة تشغيل الجهاز وتصفير العدّاد).
     */
    public static function bitsPerSecond(?int $previous, int $current, float $elapsedSeconds, int $counterBits = 64): ?int
    {
        if ($previous === null || $elapsedSeconds < 1) {
            return null;
        }

        if ($current >= $previous) {
            $delta = $current - $previous;
        } elseif ($counterBits === 32) {
            // العدّاد 32-bit يعود إلى الصفر بعد 2^32
            $delta = (4294967296 - $previous) + $current;
        } else {
            // عدّاد 64-bit لا يلتف عملياً؛ النقصان يعني إعادة تشغيل الجهاز
            return null;
        }

        return (int) round(($delta * 8) / $elapsedSeconds);
    }
}
