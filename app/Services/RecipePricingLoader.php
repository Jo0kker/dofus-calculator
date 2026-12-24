<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class RecipePricingLoader
{
    /** @param  Collection<int, Item>  $items */
    public function load(Collection $items, Server $server, ?User $user, bool $contributors = false): void
    {
        $relations = [
            'prices' => fn ($query) => $query
                ->where('server_id', $server->id)
                ->where('status', ItemPrice::STATUS_APPROVED)
                ->when($contributors, fn ($prices) => $prices->with('user:id,name,price_contributions_count')),
        ];
        if ($user) {
            $personal = fn ($query) => $query->where('user_id', $user->id)->where('server_id', $server->id);
            $relations['personalPrices'] = $personal;
            $relations['pricePreferences'] = $personal;
        }

        // Grouper les requêtes par profondeur de recette. Une ressource commune à
        // plusieurs recettes n'est chargée qu'une fois pour ce serveur et ce compte.
        $loaded = [];
        while ($items->isNotEmpty()) {
            $batch = $items->reject(fn (Item $item) => isset($loaded[$item->id]))->unique('id')->values();
            $batch->load($relations);
            $batch->loadMissing([
                'recipe.ingredients' => fn ($query) => $query->select('items.id', 'items.name', 'items.image_url'),
            ]);
            $next = [];
            foreach ($batch as $item) {
                $loaded[$item->id] = $item;
                foreach ($item->recipe?->ingredients ?? [] as $ingredient) {
                    $next[] = $ingredient;
                }
            }

            // Ne pas remplacer l'objet entier. Sa quantité (pivot) dépend de la recette.
            foreach ($items as $item) {
                $source = $loaded[$item->id];
                if ($source !== $item) {
                    foreach (['recipe', ...array_keys($relations)] as $name) {
                        $item->setRelation($name, $source->getRelation($name));
                    }
                }
            }
            $items = new Collection($next);
        }
    }
}
