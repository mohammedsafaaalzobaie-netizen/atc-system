<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Wi-Fi network (router).
 *  - internal: belongs to a room, and through it to a block.
 *  - external: covers the whole camp; no block or room.
 *  - company: belongs to a company (company_id); no block or room.
 * The password is stored and shown as plain text on purpose: front-desk
 * staff read it out to guests.
 */
class Wifi extends Model
{
    public const INTERNAL = 'internal';

    public const EXTERNAL = 'external';

    public const COMPANY = 'company';

    protected $fillable = [
        'name',
        'password',
        'block_id',
        'room_id',
        'company_id',
        'type',
        'description',
    ];

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeInternal(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('type')->orWhereNotIn('type', [self::EXTERNAL, self::COMPANY]));
    }

    public function scopeExternal(Builder $query): Builder
    {
        return $query->where('type', self::EXTERNAL);
    }

    public function scopeOfCompany(Builder $query): Builder
    {
        return $query->where('type', self::COMPANY);
    }

    public function isCompany(): bool
    {
        return $this->type === self::COMPANY;
    }

    public function isExternal(): bool
    {
        return $this->type === self::EXTERNAL;
    }
}
