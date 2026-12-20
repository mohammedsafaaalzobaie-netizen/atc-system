<?php

namespace App\Models;

use App\Models\Concerns\FormatsBitrate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'device_id', 'interface_name', 'rx_bps', 'tx_bps', 'ping_ms', 'packet_loss', 'recorded_at',
])]
class DeviceTrafficLog extends Model
{
    use FormatsBitrate;
    use MassPrunable;

    /** جدول سجلات كثيرة: لا نحتاج created_at / updated_at. */
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'rx_bps'      => 'integer',
            'tx_bps'      => 'integer',
            'ping_ms'     => 'decimal:2',
            'packet_loss' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** يحدد السجلات القديمة التي يحذفها الأمر: php artisan model:prune */
    public function prunable(): Builder
    {
        return static::where(
            'recorded_at',
            '<',
            now()->subDays((int) config('monitoring.log_retention_days', 30))
        );
    }

    protected function rxFormatted(): Attribute
    {
        return Attribute::get(fn () => self::formatBps($this->rx_bps));
    }

    protected function txFormatted(): Attribute
    {
        return Attribute::get(fn () => self::formatBps($this->tx_bps));
    }

    protected function rxMbps(): Attribute
    {
        return Attribute::get(fn () => self::bpsToMbps($this->rx_bps));
    }

    protected function txMbps(): Attribute
    {
        return Attribute::get(fn () => self::bpsToMbps($this->tx_bps));
    }
}
