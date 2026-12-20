<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Block extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderByRaw('LENGTH(room_number), room_number');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function wifis(): HasMany
    {
        return $this->hasMany(Wifi::class);
    }
}
