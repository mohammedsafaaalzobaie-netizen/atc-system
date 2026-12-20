<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\Process;
use Throwable;

final class Pinger
{
    /**
     * @return array{online: bool, avg_ms: ?float, loss: float, error: ?string}
     *         error لا يُملأ إلا عند مشكلة في الأداة أو العنوان، وليس عند عدم الرد.
     */
    public static function probe(string $host, int $count = 3, int $timeout = 1): array
    {
        if (! self::isSafeHost($host)) {
            return ['online' => false, 'avg_ms' => null, 'loss' => 100.0, 'error' => 'عنوان الجهاز غير صالح'];
        }

        try {
            $result = Process::timeout($count * ($timeout + 1) + 5)
                ->run(['ping', '-c', (string) $count, '-W', (string) $timeout, '-q', $host]);
        } catch (Throwable $e) {
            return ['online' => false, 'avg_ms' => null, 'loss' => 100.0, 'error' => 'تعذّر تشغيل ping: ' . $e->getMessage()];
        }

        $output = $result->output() . $result->errorOutput();

        if ($result->exitCode() === 127 || str_contains($output, 'not found')) {
            return ['online' => false, 'avg_ms' => null, 'loss' => 100.0, 'error' => 'أداة ping غير مثبتة في الحاوية'];
        }

        $loss = 100.0;
        if (preg_match('/([\d.]+)% packet loss/', $output, $m)) {
            $loss = (float) $m[1];
        }

        $avg = null;
        if (preg_match('/=\s*[\d.]+\/([\d.]+)\/[\d.]+/', $output, $m)) {
            $avg = (float) $m[1];
        }

        return [
            'online' => $loss < 100.0,
            'avg_ms' => $avg,
            'loss'   => $loss,
            'error'  => null,
        ];
    }

    /** يمنع تمرير قيمة تبدأ بـ "-" فتُفسَّر كخيار لأمر ping. */
    private static function isSafeHost(string $host): bool
    {
        if ($host === '' || $host[0] === '-') {
            return false;
        }

        return filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
