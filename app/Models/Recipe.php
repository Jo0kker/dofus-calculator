<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Recipe extends Model
{
    use SoftDeletes;

    protected $hidden = ['deleted_at'];

    protected $fillable = [
        'item_id',
        'quantity_produced',
        'profession',
        'profession_level',
    ];

    protected $casts = [
        'quantity_produced' => 'integer',
        'profession_level' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'recipe_ingredients')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function calculateCost(Server $server, array &$calculated = [], ?User $user = null): ?float
    {
        if (! array_key_exists($this->item_id, $calculated)) {
            $calculated[$this->item_id] = $this->costBreakdown($server, $user)['total'];
        }

        return $calculated[$this->item_id];
    }

    /** Le coût et le détail des ingrédients proviennent toujours du même calcul. */
    public function costBreakdown(Server $server, ?User $user = null, int $crafts = 1): array
    {
        $memo = [];

        return $this->priceBatch($server, $user, $crafts, $memo, []);
    }

    private function priceBatch(Server $server, ?User $user, int $crafts, array &$memo, array $ancestors): array
    {
        if (isset($ancestors[$this->item_id]) || $this->ingredients->isEmpty()) {
            return ['total' => null, 'ingredients' => []];
        }

        // Les lots indivisibles peuvent rendre le meilleur choix différent selon la quantité.
        $key = $this->item_id.':'.$crafts;
        if (isset($memo[$key])) {
            return $memo[$key];
        }
        $ancestors[$this->item_id] = true;
        $total = 0;
        $ingredients = [];
        foreach ($this->ingredients as $ingredient) {
            $quantity = $crafts * $ingredient->pivot->quantity;
            $direct = $ingredient->getPriceForServer($server, $user);
            $buyCost = $direct ? $direct->price * $quantity : null;
            $recipe = $ingredient->recipe;
            $craftCount = $recipe ? (int) ceil($quantity / max(1, $recipe->quantity_produced)) : 0;
            $subtree = $recipe?->priceBatch($server, $user, $craftCount, $memo, $ancestors);
            $craftCost = $subtree['total'] ?? null;
            $craft = $craftCost !== null && ($buyCost === null || $craftCost < $buyCost);
            $cost = $craft ? $craftCost : $buyCost;
            $ingredients[] = [
                'item' => $ingredient,
                'quantity' => $quantity,
                'direct' => $direct,
                'method' => $craft ? 'craft' : ($direct ? 'buy' : 'unavailable'),
                'craftCount' => $craftCount,
                'craftCost' => $craftCost,
                'total' => $cost,
                'subtree' => $craft ? $subtree : null,
            ];
            $total = $cost === null || $total === null ? null : $total + $cost;
        }

        return $memo[$key] = ['total' => $total, 'ingredients' => $ingredients];
    }

    public function calculateProfit(Server $server, ?User $user = null): ?array
    {
        $calculated = [];
        $cost = $this->calculateCost($server, $calculated, $user);
        if ($cost === null) {
            return null;
        }

        $itemPrice = $this->item->getPriceForServer($server, $user);
        if (! $itemPrice) {
            return null;
        }

        $revenue = $itemPrice->price * max(1, $this->quantity_produced);
        $profit = $revenue - $cost;
        $profitMargin = $cost > 0 ? ($profit / $cost) * 100 : 0;

        return [
            'cost' => $cost,
            'revenue' => $revenue,
            'profit' => $profit,
            'profit_margin' => $profitMargin,
        ];
    }
}
