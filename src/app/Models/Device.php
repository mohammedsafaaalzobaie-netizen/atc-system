<?php

namespace App\Models;

use App\Models\Concerns\FormatsBitrate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    // الهوية والتصنيف
    'name', 'hostname', 'device_category', 'protocol',
    // الشركة والموقع
    'vendor', 'model', 'serial_number', 'location', 'latitude', 'longitude',
    // مكان التركيب (اختياري): البلوك والغرفة
    'block_id', 'room_id',
    // الشبكة
    'ip_address', 'subnet_cidr', 'gateway_ip', 'mac_address', 'monitored_interface', 'interface_index',
    // SNMP
    'snmp_community', 'snmp_port', 'snmp_v3_user', 'snmp_v3_auth_protocol', 'snmp_v3_auth_pass',
    'snmp_v3_priv_protocol', 'snmp_v3_priv_pass',
    // الدخول والـ API
    'username', 'password', 'api_port', 'winbox_port', 'ssh_port', 'web_port', 'use_ssl',
    // الحالة والمراقبة
    'status', 'is_monitoring_enabled', 'check_interval_seconds', 'last_ping_ms', 'cpu_usage', 'memory_usage',
    'uptime', 'current_rx_bps', 'current_tx_bps', 'last_seen_at',
    'last_polled_at', 'consecutive_failures', 'last_rx_octets', 'last_tx_octets', 'counters_at',
    // إدارية
    'notes',
])]
class Device extends Model
{
    use FormatsBitrate;
    use SoftDeletes;

    public const CATEGORIES = [
        'router'        => 'راوتر',
        'switch'        => 'سويتش',
        'access_point'  => 'Access Point',
        'wireless_link' => 'رابط لاسلكي',
        'olt'           => 'OLT',
        'onu'           => 'ONU',
        'firewall'      => 'جدار ناري',
        'server'        => 'سيرفر',
        'ups'           => 'UPS',
        'nvr_camera'    => 'NVR / كاميرا',
        'other'         => 'أخرى',
    ];

    public const PROTOCOLS = [
        'mikrotik_api' => 'MikroTik API',
        'snmp_v1'      => 'SNMP v1',
        'snmp_v2c'     => 'SNMP v2c',
        'snmp_v3'      => 'SNMP v3',
        'icmp_ping'    => 'ICMP Ping',
        'ssh'          => 'SSH',
        'rest_api'     => 'REST API',
    ];

    public const SNMP_PROTOCOLS = ['snmp_v1', 'snmp_v2c', 'snmp_v3'];

    /** الألوان أسماء فقط؛ الواجهة تحوّلها إلى ألوانها لاحقاً. */
    public const STATUSES = [
        'online'      => ['label' => 'متصل',      'color' => 'green'],
        'offline'     => ['label' => 'غير متصل',  'color' => 'red'],
        'warning'     => ['label' => 'تحذير',     'color' => 'orange'],
        'maintenance' => ['label' => 'صيانة',     'color' => 'gray'],
    ];

    /** لا تظهر هذه الحقول عند تحويل الموديل إلى JSON أو مصفوفة. */
    protected $hidden = [
        'password',
        'snmp_community',
        'snmp_v3_user',
        'snmp_v3_auth_pass',
        'snmp_v3_priv_pass',
    ];

    protected function casts(): array
    {
        return [
            // تشفير تلقائي عند الحفظ وفك عند القراءة (يعتمد على APP_KEY)
            'password'          => 'encrypted',
            'snmp_community'    => 'encrypted',
            'snmp_v3_user'      => 'encrypted',
            'snmp_v3_auth_pass' => 'encrypted',
            'snmp_v3_priv_pass' => 'encrypted',

            'use_ssl'               => 'boolean',
            'is_monitoring_enabled' => 'boolean',

            'latitude'     => 'decimal:7',
            'longitude'    => 'decimal:7',
            'last_ping_ms' => 'decimal:2',
            'cpu_usage'    => 'decimal:2',
            'memory_usage' => 'decimal:2',

            'uptime'         => 'integer',
            'current_rx_bps' => 'integer',
            'current_tx_bps' => 'integer',
            'last_rx_octets' => 'integer',
            'last_tx_octets' => 'integer',

            'last_seen_at'   => 'datetime',
            'last_polled_at' => 'datetime',
            'counters_at'    => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------
     | العلاقات
     |------------------------------------------------------------------ */

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function wifiSsids(): HasMany
    {
        return $this->hasMany(DeviceWifiSsid::class);
    }

    public function trafficLogs(): HasMany
    {
        return $this->hasMany(DeviceTrafficLog::class);
    }

    public function outages(): HasMany
    {
        return $this->hasMany(DeviceOutage::class);
    }

    public function latestTrafficLog(): HasOne
    {
        return $this->hasOne(DeviceTrafficLog::class)->latestOfMany('recorded_at');
    }

    /* ------------------------------------------------------------------
     | Scopes
     |------------------------------------------------------------------ */

    public function scopeMonitored(Builder $query): Builder
    {
        return $query->where('is_monitoring_enabled', true);
    }

    /** الأجهزة التي حان وقت فحصها حسب check_interval_seconds لكل جهاز. */
    public function scopeDue(Builder $query): Builder
    {
        return $query->monitored()->where(function (Builder $q) {
            $q->whereNull('last_polled_at')
                ->orWhereRaw(
                    'last_polled_at <= DATE_SUB(?, INTERVAL check_interval_seconds SECOND)',
                    [now()->toDateTimeString()]
                );
        });
    }

    /* ------------------------------------------------------------------
     | Helpers
     |------------------------------------------------------------------ */

    public function usesSnmp(): bool
    {
        return in_array($this->protocol, self::SNMP_PROTOCOLS, true);
    }

    public function usesMikrotikApi(): bool
    {
        return $this->protocol === 'mikrotik_api';
    }

    /* ------------------------------------------------------------------
     | Accessors (تُستخدم في الواجهة: $device->rx_formatted ...)
     |------------------------------------------------------------------ */

    /** مكان الجهاز للعرض: "بلوك A · غرفة 101"، أو null إن لم يُحدَّد. */
    protected function placeLabel(): Attribute
    {
        return Attribute::get(function () {
            $parts = array_filter([
                $this->block?->name,
                $this->room ? __('غرفة :room', ['room' => $this->room->room_number]) : null,
            ]);

            return $parts ? implode(' · ', $parts) : null;
        });
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(fn () => __(self::CATEGORIES[$this->device_category] ?? (string) $this->device_category));
    }

    protected function protocolLabel(): Attribute
    {
        return Attribute::get(fn () => self::PROTOCOLS[$this->protocol] ?? $this->protocol);
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => __(self::STATUSES[$this->status]['label'] ?? (string) $this->status));
    }

    protected function statusColor(): Attribute
    {
        return Attribute::get(fn () => self::STATUSES[$this->status]['color'] ?? 'gray');
    }

    protected function rxFormatted(): Attribute
    {
        return Attribute::get(fn () => self::formatBps($this->current_rx_bps));
    }

    protected function txFormatted(): Attribute
    {
        return Attribute::get(fn () => self::formatBps($this->current_tx_bps));
    }

    protected function rxMbps(): Attribute
    {
        return Attribute::get(fn () => self::bpsToMbps($this->current_rx_bps));
    }

    protected function txMbps(): Attribute
    {
        return Attribute::get(fn () => self::bpsToMbps($this->current_tx_bps));
    }

    protected function uptimeHuman(): Attribute
    {
        return Attribute::get(function () {
            if ($this->uptime === null) {
                return '—';
            }

            $seconds = (int) $this->uptime;
            $days    = intdiv($seconds, 86400);
            $hours   = intdiv($seconds % 86400, 3600);
            $minutes = intdiv($seconds % 3600, 60);

            $parts = [];
            if ($days)  { $parts[] = __(':n يوم', ['n' => $days]); }
            if ($hours) { $parts[] = __(':n ساعة', ['n' => $hours]); }
            if ($minutes || ! $parts) { $parts[] = __(':n دقيقة', ['n' => $minutes]); }

            return implode(' ', $parts);
        });
    }
}
