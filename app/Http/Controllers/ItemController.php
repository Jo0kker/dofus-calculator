<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\PersonalItemPrice;
use App\Models\Recipe;
use App\Models\Server;
use App\Models\User;
use App\Services\RecipePricingLoader;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ItemController extends Controller
{
    public function __construct(private readonly RecipePricingLoader $pricing) {}

    private function catalogQuery()
    {
        return Item::query()
            ->select(['id', 'name', 'level', 'type', 'image_url'])
            ->with('recipe:id,item_id,profession')
            ->withMarketPrice(session('selected_server_id'));
    }

    public function suggestions(Request $request)
    {
        $data = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']]);

        return response()->json([
            'server_id' => session('selected_server_id'),
            'items' => $this->catalogQuery()
                ->matchingName($data['search'])
                ->orderBy('name')
                ->orderBy('id')
                ->limit(6)
                ->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:100'],
            'profession' => ['nullable', 'string', 'max:100'],
            'min_level' => ['nullable', 'integer', 'between:1,200'],
            'max_level' => ['nullable', 'integer', 'between:1,200'],
        ]);
        $query = $this->catalogQuery();

        if ($request->filled('search')) {
            $query->matchingName($filters['search']);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('profession')) {
            $query->whereHas('recipe', fn ($recipeQuery) => $recipeQuery
                ->where('profession', $request->profession));
        }

        if ($request->filled('min_level')) {
            $query->where('level', '>=', $request->min_level);
        }

        if ($request->filled('max_level')) {
            $query->where('level', '<=', $request->max_level);
        }

        $items = $query->with('recipe:id,item_id,profession,quantity_produced')
            ->orderBy('name')->orderBy('id')->paginate(20)->appends($filters);
        $server = Server::query()->selectable()->find(session('selected_server_id'));
        if ($server) {
            $this->pricing->load($items->getCollection(), $server, null);
        }

        // Les comparaisons du catalogue utilisent les prix publics. Les relations
        // chargées pour le calcul restent côté serveur.
        $items->through(fn (Item $item) => [
            ...$item->only('id', 'name', 'level', 'type', 'image_url', 'market_price'),
            'recipe' => $item->recipe?->only('profession', 'quantity_produced'),
            'cost' => $server ? $item->recipe?->calculateCost($server) : null,
        ]);

        $types = Item::distinct()->orderBy('type')->pluck('type')->filter()->values();
        $professions = Recipe::query()
            ->whereNotNull('profession')
            ->distinct()
            ->orderBy('profession')
            ->pluck('profession');

        return Inertia::render('Items/Index', [
            'items' => $items,
            'filters' => $filters,
            'types' => $types,
            'professions' => $professions,
            'favoriteItemIds' => $this->favoriteItemIds($request),
        ]);
    }

    public function show(Item $item, Request $request)
    {
        $serverId = session('selected_server_id');
        $userId = $request->user()?->id;
        $market = fn ($query) => $query
            ->select('id', 'item_id', 'server_id', 'price', 'created_by', 'updated_at')
            ->where('status', ItemPrice::STATUS_APPROVED)
            ->where('server_id', $serverId)
            ->with('user:id,name,price_contributions_count')
            ->latest('updated_at');

        $relations = [
            'prices' => $market,
            'recipe:id,item_id,profession,profession_level,quantity_produced',
            'recipe.ingredients:id,name,level,image_url',
            'recipe.ingredients.prices' => $market,
            'recipe.ingredients.recipe:id,item_id',
            'priceHistories' => fn ($query) => $query
                ->select('id', 'item_id', 'server_id', 'price', 'created_at')
                ->where('server_id', $serverId)
                ->whereNull('rejected_at')
                ->where('created_at', '>=', now()->subDays(30))
                ->latest()->orderByDesc('id')->limit(30),
        ];
        if ($userId) {
            $personal = fn ($query) => $query->where('user_id', $userId)->where('server_id', $serverId);
            foreach (['', 'recipe.ingredients.'] as $prefix) {
                $relations[$prefix.'personalPrices'] = fn ($query) => $personal($query)
                    ->select('item_id', 'server_id', 'price', 'updated_at');
                $relations[$prefix.'pricePreferences'] = fn ($query) => $personal($query)
                    ->select('item_id', 'server_id', 'mode');
            }
        }
        $item->load($relations);

        // Les clés de liaison sont utiles à Eloquent, seul le pseudonyme est public.
        foreach ([$item, ...($item->recipe?->ingredients ?? [])] as $entry) {
            foreach ($entry->prices as $price) {
                $price->makeHidden('created_by');
                $price->user?->setVisible(['name', 'price_contributions_count']);
            }
            $entry->pivot?->setVisible(['quantity']);
        }
        $item->metadata = ['description' => $item->metadata['description'] ?? null];

        $usedInRecipes = $item->usedInRecipes()
            ->whereHas('item')
            ->with('item:id,name,type,level,image_url')
            ->get(['recipes.id', 'recipes.item_id', 'profession', 'profession_level', 'quantity_produced'])
            ->makeHidden('pivot');
        $favoriteIds = $this->favoriteItemIds($request);

        return Inertia::render('Items/Show', [
            'item' => $item,
            'usedInRecipes' => $usedInRecipes,
            'isFavorite' => in_array($item->id, $favoriteIds, true),
            'favoriteItemIds' => $favoriteIds,
        ]);
    }

    private function favoriteItemIds(Request $request): array
    {
        if (! $request->user()) {
            return [];
        }

        return $request->user()
            ->favoriteItems()
            ->pluck('items.id')
            ->map(fn ($itemId) => (int) $itemId)
            ->all();
    }

    public function calculateRecursiveCost(Item $item, Request $request)
    {
        $serverId = filter_var($request->input('server_id'), FILTER_VALIDATE_INT);

        if (! $serverId || $serverId < 1) {
            return response()->json(['error' => 'Server ID required'], 400);
        }

        $server = Server::query()->selectable()->find($serverId);

        if (! $server) {
            return response()->json(['error' => 'Server not found'], 404);
        }

        $request->validate(['crafts' => ['sometimes', 'integer', 'between:1,99999']]);
        $crafts = $request->integer('crafts', 1);
        $item->loadMissing('recipe');

        if (! $item->recipe) {
            return response()->json(['error' => 'Item has no recipe'], 404);
        }

        $this->pricing->load($item->newCollection([$item]), $server, $request->user(), contributors: true);

        $plan = $item->recipe->costBreakdown($server, $request->user(), $crafts);
        $directPrice = $item->getPriceForServer($server, $request->user());
        $amount = $crafts * max(1, $item->recipe->quantity_produced);

        return response()->json([
            'craftCost' => $plan['total'],
            'directPrice' => $directPrice?->price,
            'directPriceSource' => $this->priceSourcePayload($item, $directPrice, $server, $request->user()),
            'craftTree' => $this->buildCraftTree($plan, $server, $request->user()),
            'bestOption' => $this->determineBestOption($plan['total'], $directPrice, $amount),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function buildCraftTree(array $plan, Server $server, ?User $user): array
    {
        $ingredients = [];
        foreach ($plan['ingredients'] as $entry) {
            $ingredient = $entry['item'];
            $source = $this->priceSourcePayload($ingredient, $entry['direct'], $server, $user);
            $ingredients[] = [
                ...$ingredient->only('id', 'name', 'image_url'),
                'quantity' => $entry['quantity'],
                'directPrice' => $entry['direct']?->price,
                'directPriceSource' => $source,
                'hasCraft' => $ingredient->recipe !== null,
                'craftCount' => $entry['craftCount'],
                'craftCost' => $entry['craftCount'] && $entry['craftCost'] !== null
                    ? $entry['craftCost'] / $entry['craftCount'] : null,
                'usedPrice' => $entry['total'] !== null ? $entry['total'] / max(1, $entry['quantity']) : null,
                'totalPrice' => $entry['total'],
                'usedPriceSource' => $entry['method'] === 'buy' ? $source : null,
                'usedMethod' => $entry['method'],
                'craftTree' => $entry['subtree'] ? $this->buildCraftTree($entry['subtree'], $server, $user) : null,
            ];
        }

        return ['ingredients' => $ingredients, 'totalCost' => $plan['total']];
    }

    private function priceSourcePayload(Item $item, ItemPrice|PersonalItemPrice|null $price, Server $server, ?User $user): ?array
    {
        if (! $price) {
            return null;
        }

        if ($price instanceof PersonalItemPrice) {
            return [
                'type' => 'personal',
                'label' => 'Perso',
                'isFallback' => false,
                'contributor' => null,
            ];
        }

        $price->loadMissing('user:id,name,price_contributions_count');

        return [
            'type' => 'community',
            'label' => 'HDV',
            'isFallback' => $user && $item->getPriceModeForServer($server, $user) === 'personal',
            'contributor' => $price->user ? [
                'name' => $price->user->name,
                'price_contributions_count' => $price->user->price_contributions_count,
            ] : null,
        ];
    }

    private function determineBestOption(?float $craftCost, ItemPrice|PersonalItemPrice|null $directPrice, int $amount): string
    {
        if ($craftCost === null && $directPrice === null) {
            return 'none';
        }

        if ($craftCost === null) {
            return 'buy';
        }

        if ($directPrice === null) {
            return 'craft';
        }

        return $craftCost < $directPrice->price * $amount ? 'craft' : 'buy';
    }
}
