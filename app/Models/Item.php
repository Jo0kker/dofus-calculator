<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $hidden = ['deleted_at'];

    protected $fillable = [
        'dofusdb_id',
        'name',
        'type',
        'category',
        'level',
        'image_url',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'level' => 'integer',
        'dofusdb_id' => 'integer',
    ];

    public function scopeWithMarketPrice(Builder $query, ?int $serverId): Builder
    {
        return $query->addSelect(['market_price' => ItemPrice::query()
            ->select('price')
            ->whereColumn('item_prices.item_id', 'items.id')
            ->where('server_id', $serverId)
            ->where('status', ItemPrice::STATUS_APPROVED)
            ->limit(1),
        ]);
    }

    public function scopeMatchingName(Builder $query, string $search): Builder
    {
        // Même normalisation pour les suggestions et le catalogue, sans extension
        // PostgreSQL ni modification du contrat de recherche de l'API mobile.
        $accents = 'àâäáãåçéèêëíìîïñóòôöõúùûüÿ';
        $plain = 'aaaaaaceeeeiiiinooooouuuuy';
        $map = array_combine(mb_str_split($accents), str_split($plain)) + ['œ' => 'oe', 'æ' => 'ae', '’' => "'"];
        $normalize = static fn (string $text) => strtr(mb_strtolower($text), $map);
        $connection = $query->getConnection();

        if ($connection->getDriverName() === 'sqlite') {
            $connection->getPdo()->sqliteCreateFunction('fold_name', $normalize, 1);
            $column = 'fold_name(items.name)';
        } else {
            $column = "translate(lower(items.name), '{$accents}’', '$plain' || chr(39))";
            $column = "replace(replace($column, 'œ', 'oe'), 'æ', 'ae')";
        }

        $term = $normalize(trim($search));
        $literal = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);

        return $query->whereRaw("$column LIKE ? ESCAPE '!'", ["%$literal%"])
            ->orderByRaw("CASE WHEN $column = ? THEN 0 WHEN $column LIKE ? ESCAPE '!' THEN 1 ELSE 2 END", [$term, "$literal%"]);
    }

    public function recipe(): HasOne
    {
        return $this->hasOne(Recipe::class);
    }

    public function usedInRecipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class, 'recipe_ingredients')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ItemPrice::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function personalPrices(): HasMany
    {
        return $this->hasMany(PersonalItemPrice::class);
    }

    public function pricePreferences(): HasMany
    {
        return $this->hasMany(UserItemPricePreference::class);
    }

    public function getPriceModeForServer(Server $server, ?User $user = null): string
    {
        if (! $user) {
            return 'community';
        }

        $preference = $this->relationLoaded('pricePreferences')
            ? $this->pricePreferences
                ->where('user_id', $user->id)
                ->firstWhere('server_id', $server->id)
            : $this->pricePreferences()
                ->where('user_id', $user->id)
                ->where('server_id', $server->id)
                ->first();

        return $preference?->mode === 'personal' ? 'personal' : 'community';
    }

    public function getPriceForServer(Server $server, ?User $user = null): ItemPrice|PersonalItemPrice|null
    {
        if ($this->getPriceModeForServer($server, $user) === 'personal') {
            $personalPrice = $this->relationLoaded('personalPrices')
                ? $this->personalPrices
                    ->where('user_id', $user->id)
                    ->firstWhere('server_id', $server->id)
                : $this->personalPrices()
                    ->where('user_id', $user->id)
                    ->where('server_id', $server->id)
                    ->first();

            if ($personalPrice) {
                return $personalPrice;
            }
        }

        if ($this->relationLoaded('prices')) {
            return $this->prices
                ->where('server_id', $server->id)
                ->where('status', ItemPrice::STATUS_APPROVED)
                ->sortByDesc('updated_at')
                ->first();
        }

        return $this->prices()
            ->where('server_id', $server->id)
            ->where('status', ItemPrice::STATUS_APPROVED)
            ->orderBy('updated_at', 'desc')
            ->first();
    }
}
