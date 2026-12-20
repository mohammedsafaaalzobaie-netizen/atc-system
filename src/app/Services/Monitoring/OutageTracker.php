<?php

namespace App\Services\Monitoring;

use App\Models\Device;
use App\Models\DeviceOutage;
use App\Notifications\DeviceStatusChanged;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * يفتح فترة انقطاع عندما يصبح الجهاز offline، ويغلقها عند رجوعه،
 * ويرسل تنبيهاً في الحالتين (إن كانت التنبيهات مفعّلة).
 */
class OutageTracker
{
    public static function record(Device $device, string $newStatus, CarbonInterface $now): void
    {
        $open = DeviceOutage::where('device_id', $device->id)->open()->latest('started_at')->first();

        if ($newStatus === 'offline' && ! $open) {
            // بدأ الانقطاع عند آخر مرة رُئي فيها الجهاز إن كانت قريبة، وإلا الآن
            $since = $device->last_seen_at && $device->last_seen_at->lt($now) && $device->last_seen_at->gt($now->copy()->subHour())
                ? $device->last_seen_at
                : $now;

            $outage = DeviceOutage::create(['device_id' => $device->id, 'started_at' => $since]);
            self::alert($device, 'down', $outage);

            return;
        }

        if ($newStatus !== 'offline' && $open) {
            $open->update(['ended_at' => $now]);

            // الصيانة اليدوية تغلق الفترة بلا تنبيه "رجع"
            if ($newStatus !== 'maintenance') {
                self::alert($device, 'up', $open);
            }
        }
    }

    private static function alert(Device $device, string $event, DeviceOutage $outage): void
    {
        try {
            DeviceStatusChanged::sendToConfiguredRecipients($device, $event, $outage);
        } catch (Throwable $e) {
            Log::warning("تعذّر إرسال تنبيه الجهاز #{$device->id}: {$e->getMessage()}");
        }
    }
}
