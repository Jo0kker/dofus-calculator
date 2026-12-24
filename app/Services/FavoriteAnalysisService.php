<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Collection;

class FavoriteAnalysisService
{
    public function __construct(private readonly RecipePricingLoader $pricing) {}

    public function forUser(User $user, ?Server $server, bool $includeCraftTree = true): Collection
    {
        $favorites = $user->favoriteItems()
            ->with('recipe')
            ->orderByPivot('created_at', 'desc')
            ->get();

        if ($server) {
            $this->pricing->load($favorites, $server, $user);
        }

        return $favorites->map(fn (Item $item) => $server
            ? $this->analyze($item, $server, $user, $includeCraftTree)
            : $this->withoutAnalysis($item));
    }

    private function analyze(Item $item, Server $server, User $user, bool $includeCraftTree): array
    {
        $analysis = $this->withoutAnalysis($item);
        $directPrice = $item->getPriceForServer($server, $user);

        if ($directPrice) {
            $analysis['direct_price'] = $directPrice->price * max(1, $item->recipe?->quantity_produced);
        }

        if ($item->recipe) {
            $plan = $item->recipe->costBreakdown($server, $user);
            $analysis['craft_cost'] = $plan['total'];
            if ($includeCraftTree && $plan['total'] !== null) {
                $analysis['craft_tree'] = $this->buildCraftTree($plan);
            }
        }

        if ($analysis['direct_price'] !== null && $analysis['craft_cost'] !== null) {
            if ($analysis['craft_cost'] < $analysis['direct_price']) {
                $analysis['best_option'] = 'craft';
                $analysis['savings'] = $analysis['direct_price'] - $analysis['craft_cost'];
            } else {
                $analysis['best_option'] = 'buy';
                $analysis['savings'] = $analysis['craft_cost'] - $analysis['direct_price'];
            }
        } elseif ($analysis['direct_price'] !== null) {
            $analysis['best_option'] = 'buy';
        } elseif ($analysis['craft_cost'] !== null) {
            $analysis['best_option'] = 'craft';
        }

        return $analysis;
    }

    private function withoutAnalysis(Item $item): array
    {
        return [
            'item' => $item,
            'direct_price' => null,
            'craft_cost' => null,
            'best_option' => 'unavailable',
            'savings' => 0,
            'craft_tree' => null,
        ];
    }

    private function buildCraftTree(array $plan): array
    {
        $tree = [];
        foreach ($plan['ingredients'] as $entry) {
            $tree[] = [
                'item' => $entry['item']->only('id', 'name', 'image_url'),
                'quantity' => $entry['quantity'],
                'direct_price' => $entry['direct']?->price,
                'craft_count' => $entry['craftCount'],
                'craft_cost' => $entry['craftCost'],
                'total_price' => $entry['total'],
                'chosen_method' => $entry['method'],
                'subtree' => $entry['subtree'] ? $this->buildCraftTree($entry['subtree']) : [],
            ];
        }

        return $tree;
    }
}
