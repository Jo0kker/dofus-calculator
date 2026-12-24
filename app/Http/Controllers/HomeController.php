<?php

namespace App\Http\Controllers;

use App\Models\ItemPrice;
use App\Models\Recipe;
use App\Models\Server;
use App\Services\RecipePricingLoader;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __construct(private readonly RecipePricingLoader $pricing) {}

    public function index()
    {
        return Inertia::render('Home', [
            'recentPrices' => fn () => $this->market(Server::selectable()->find(session('selected_server_id'))),
            'professions' => fn () => Recipe::query()
                ->whereNotNull('profession')
                ->whereHas('item')
                ->select('profession')
                ->selectRaw('count(*) as total')
                ->groupBy('profession')
                ->orderByDesc('total')
                ->orderBy('profession')
                ->get(),
        ]);
    }

    private function market(?Server $server): array
    {
        if (! $server) {
            return [];
        }

        $prices = ItemPrice::query()
            ->select('item_id', 'price', 'updated_at')
            ->where('server_id', $server->id)
            ->where('status', ItemPrice::STATUS_APPROVED)
            ->whereHas('item')
            ->with([
                'item:id,name,type,level,image_url',
                'item.priceHistories' => fn ($query) => $query
                    ->select('item_id', 'price')
                    ->where('server_id', $server->id)
                    ->whereNull('rejected_at')
                    ->where('created_at', '>=', now()->subDays(30))
                    ->latest()->orderByDesc('id')->limit(12),
            ])
            ->latest('updated_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        // Le marché est public. Même connecté, on compare seulement les prix HDV.
        $this->pricing->load($prices->map(fn (ItemPrice $price) => $price->item), $server, null);

        return $prices->map(function (ItemPrice $price) use ($server) {
            $item = $price->item;

            return [
                ...$price->only('item_id', 'price', 'updated_at'),
                'item' => $item->only('id', 'name', 'level', 'image_url', 'type'),
                'recipe' => $item->recipe?->only('profession', 'profession_level', 'quantity_produced'),
                'cost' => $item->recipe?->calculateCost($server),
                'trend' => $item->priceHistories->pluck('price')->reverse()->values(),
            ];
        })->all();
    }
}
