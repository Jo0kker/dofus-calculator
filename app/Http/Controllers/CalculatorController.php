<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\Server;
use App\Services\RecipePricingLoader;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CalculatorController extends Controller
{
    public function __construct(private readonly RecipePricingLoader $pricing) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'profession' => ['nullable', 'string', 'max:100'],
            'min_level' => ['nullable', 'integer', 'between:1,200'],
            'max_level' => ['nullable', 'integer', 'between:1,200'],
            'sort_by' => ['nullable', 'in:profit,profit_margin,revenue,cost'],
        ]);
        $server = Server::find(session('selected_server_id'));
        $profitable = [];

        if ($server && $request->filled('profession')) {
            $recipes = Recipe::query()
                ->whereHas('item')
                ->where('profession', $filters['profession'])
                ->when($request->filled('min_level'), fn ($q) => $q->where('profession_level', '>=', $filters['min_level']))
                ->when($request->filled('max_level'), fn ($q) => $q->where('profession_level', '<=', $filters['max_level']))
                ->with('item:id,name,level,type,image_url')
                ->get();

            $items = $recipes->map(fn (Recipe $recipe) => $recipe->item->setRelation('recipe', $recipe));
            $this->pricing->load($items, $server, $request->user());

            foreach ($recipes as $recipe) {
                $profit = $recipe->calculateProfit($server, $request->user());
                if ($profit && $profit['profit'] > 0) {
                    $profitable[] = [
                        'recipe' => $recipe->only('id', 'profession', 'profession_level', 'quantity_produced'),
                        'item' => $recipe->item->only('id', 'name', 'level', 'type', 'image_url'),
                        ...$profit,
                    ];
                }
            }

            $sort = $filters['sort_by'] ?? 'profit';
            usort($profitable, fn ($a, $b) => $sort === 'cost'
                ? $a[$sort] <=> $b[$sort]
                : $b[$sort] <=> $a[$sort]);
        }

        return Inertia::render('Calculator/Index', [
            'profitableRecipes' => array_slice($profitable, 0, 50),
            'professions' => Recipe::distinct()->orderBy('profession')->pluck('profession')->filter()->values(),
            'filters' => $filters,
        ]);
    }

    public function show(Recipe $recipe)
    {
        abort_unless($recipe->item, 404);

        return redirect()->route('items.show', $recipe->item);
    }
}
