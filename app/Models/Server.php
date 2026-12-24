<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    protected $fillable = [
        'dofusdb_id',
        'name',
        'slug',
        'type',
        'is_temporary',
        'is_active',
        'display_order',
        'language',
        'mono_account',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_temporary' => 'boolean',
        'mono_account' => 'boolean',
        'dofusdb_id' => 'integer',
        'display_order' => 'integer',
    ];

    public function scopeSelectable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_temporary', false);
    }

    public function itemPrices(): HasMany
    {
        return $this->hasMany(ItemPrice::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function personalItemPrices(): HasMany
    {
        return $this->hasMany(PersonalItemPrice::class);
    }

    public function userItemPricePreferences(): HasMany
    {
        return $this->hasMany(UserItemPricePreference::class);
    }
}
