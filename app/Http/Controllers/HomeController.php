<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\Recipe;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        $serverId = session('selected_server_id');

        return Inertia::render('Home', [
            'recentPrices' => fn () => ItemPrice::query()
                ->select('item_id', 'price', 'updated_at')
                ->where('server_id', $serverId)
                ->where('status', ItemPrice::STATUS_APPROVED)
                ->whereHas('item')
                ->with('item:id,name,type,level,image_url')
                ->latest('updated_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
            'professions' => fn () => Recipe::query()
                ->whereNotNull('profession')
                ->whereHas('item')
                ->select('profession')
                ->selectRaw('count(*) as total')
                ->groupBy('profession')
                ->orderByDesc('total')
                ->orderBy('profession')
                ->get(),
            'examples' => fn () => Item::query()
                ->whereIn('name', ['Gelano', 'Bois de Frêne', 'Cape du Bouftou', 'Pain d’Amakna'])
                ->orderBy('level')
                ->limit(3)
                ->get(['id', 'name']),
        ]);
    }
}
