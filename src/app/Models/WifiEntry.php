<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Old, separate Wi-Fi list that no page writes to any more. Its rows were
 * copied into blocks / rooms / companies / wifis by the migration
 * 2026_12_18_000002; the table is kept only as a backup.
 */
class WifiEntry extends Model
{
    protected $fillable = [
        'type', 'block_name', 'room_number', 'company_name',
        'name', 'ssid', 'password', 'ip_address', 'notes',
    ];
}
