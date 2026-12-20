<?php

namespace App\Services\Monitoring;

use App\Models\Device;
use App\Models\DeviceOutage;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** يحسب نسبة التشغيل ومدة التوقف لكل جهاز خلال فترة. */
class UptimeCalculator
{
    /**
     * @param  Collection<int, Device>  $devices
     * @return array<int, array{down:int, count:int, window:int, percent:?float}>
     */
    public static function forDevices(Collection $devices, CarbonInterface $from, CarbonInterface $to): array
    {
        $outages = DeviceOutage::query()
            ->whereIn('device_id', $devices->pluck('id'))
            ->overlapping($from, $to)
            ->get()
            ->groupBy('device_id');

        $stats = [];

        foreach ($devices as $device) {
            // لا نحسب ما قبل إضافة الجهاز
            $start  = $device->created_at && $device->created_at->gt($from) ? $device->created_at : $from;
            $window = max(0, (int) $start->diffInSeconds($to));
            $down   = 0;

            foreach ($outages->get($device->id, []) as $outage) {
                $s = $outage->started_at->max($start);
                $e = ($outage->ended_at ?? $to)->min($to);
                $down += max(0, (int) $s->diffInSeconds($e));
            }

            $down = min($down, $window);

            $stats[$device->id] = [
                'down'    => $down,
                'count'   => $outages->get($device->id, collect())->count(),
                'window'  => $window,
                'percent' => $device->is_monitoring_enabled && $window > 0
                    ? round(100 * ($window - $down) / $window, 2)
                    : null,
            ];
        }

        return $stats;
    }
}
