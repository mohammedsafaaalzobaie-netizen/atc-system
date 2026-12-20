<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'device_id', 'ssid_name', 'wifi_password', 'band', 'security_type', 'vlan_id', 'is_hidden', 'is_guest',
])]
class DeviceWifiSsid extends Model
{
    public const BANDS = ['2.4GHz', '5GHz', '6GHz', 'Dual/Auto'];

    public const SECURITY_TYPES = [
        'open'       => 'Open (بدون حماية)',
        'wpa-psk'    => 'WPA-PSK',
        'wpa2-psk'   => 'WPA2-PSK',
        'wpa3-sae'   => 'WPA3-SAE',
        'wpa2/wpa3'  => 'WPA2/WPA3 Mixed',
        'enterprise' => 'WPA2/WPA3-Enterprise',
    ];

    protected $hidden = ['wifi_password'];

    protected function casts(): array
    {
        return [
            'wifi_password' => 'encrypted',
            'vlan_id'       => 'integer',
            'is_hidden'     => 'boolean',
            'is_guest'      => 'boolean',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
