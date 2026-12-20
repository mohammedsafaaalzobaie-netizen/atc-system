<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** فترة انقطاع واحدة لجهاز. ended_at = null يعني أنه ما زال منقطعاً. */
#[Fillable(['device_id', 'started_at', 'ended_at'])]
class DeviceOutage extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at'   => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('ended_at');
    }

    /** الفترات التي تتقاطع مع [from, to]. */
    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->where('started_at', '<', $to)
            ->where(fn (Builder $q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $from));
    }

    /** مدة الانقطاع بالثواني (حتى الآن إن كان مستمراً). */
    protected function durationSeconds(): Attribute
    {
        return Attribute::get(fn () => (int) abs($this->started_at->diffInSeconds($this->ended_at ?? now())));
    }

    protected function durationHuman(): Attribute
    {
        return Attribute::get(fn () => self::humanDuration($this->duration_seconds));
    }

    /** ثوانٍ إلى نص قصير: "2 ساعة 5 دقيقة". */
    public static function humanDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return __(':n ثانية', ['n' => $seconds]);
        }

        $days    = intdiv($seconds, 86400);
        $hours   = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days)    { $parts[] = __(':n يوم', ['n' => $days]); }
        if ($hours)   { $parts[] = __(':n ساعة', ['n' => $hours]); }
        if ($minutes && ! $days) { $parts[] = __(':n دقيقة', ['n' => $minutes]); }

        return implode(' ', $parts);
    }
}
