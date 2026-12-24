<?php

use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->server = Server::create(['name' => 'Kourial', 'slug' => 'kourial']);
    $this->player = User::factory()->create(['server_id' => $this->server->id]);
    $this->actingAs($this->player);
    $this->ingredient = Item::create(['dofusdb_id' => 1, 'name' => 'Bois']);
    $this->price = function (Item $item, int $price) {
        ItemPrice::create([
            'server_id' => $this->server->id,
            'item_id' => $item->id,
            'price' => $price,
            'created_by' => $this->player->id,
            'status' => ItemPrice::STATUS_APPROVED,
        ]);
    };
    ($this->price)($this->ingredient, 100);
});

it('loads shared prices in batches and preserves each quantity, ranking and private price', function () {
    $this->put('/prices/item-preference', [
        'price_mode' => 'personal',
        'item_id' => $this->ingredient->id,
        'server_id' => $this->server->id,
    ])->assertSessionHasNoErrors();
    $this->post('/prices', [
        'price_mode' => 'personal',
        'item_id' => $this->ingredient->id,
        'server_id' => $this->server->id,
        'price' => 50,
    ])->assertSessionHasNoErrors();

    foreach (range(1, 60) as $quantity) {
        $item = Item::create(['dofusdb_id' => 200 + $quantity, 'name' => "Arc $quantity"]);
        $recipe = $item->recipe()->create(['profession' => 'Sculpteur', 'profession_level' => $quantity]);
        $recipe->ingredients()->attach($this->ingredient, ['quantity' => $quantity]);
        ($this->price)($item, 10000);
    }

    DB::enableQueryLog();
    $this->get('/calculator?profession=Sculpteur')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('profitableRecipes', 50)
            ->where('profitableRecipes.0.item.name', 'Arc 1')
            ->where('profitableRecipes.0.profit', 9950)
            ->where('profitableRecipes.49.cost', 2500)
            ->missing('profitableRecipes.0.recipe.ingredients')
            ->missing('profitableRecipes.0.item.personal_prices'));
    $queries = collect(DB::getQueryLog())->filter(fn ($row) => str_contains($row['query'], 'item_prices'));
    DB::disableQueryLog();
    expect($queries->count())->toBeLessThan(10);

    $other = User::factory()->create(['server_id' => $this->server->id]);
    $this->actingAs($other)->get('/calculator?profession=Sculpteur&min_level=5&max_level=10&sort_by=cost')
        ->assertInertia(fn (Assert $page) => $page->has('profitableRecipes', 6)
            ->where('profitableRecipes.0.cost', 500)
            ->where('profitableRecipes.5.cost', 1000));
});

it('shares nested ingredients across different branches without losing the pivot quantity', function () {
    $base = Item::create(['dofusdb_id' => 2, 'name' => 'Planche']);
    $plank = $base->recipe()->create(['profession' => 'Bûcheron']);
    $plank->ingredients()->attach($this->ingredient, ['quantity' => 2]);
    $item = Item::create(['dofusdb_id' => 3, 'name' => 'Arc']);
    $bow = $item->recipe()->create(['profession' => 'Sculpteur']);
    $bow->ingredients()->attach($this->ingredient, ['quantity' => 3]);
    $bow->ingredients()->attach($base, ['quantity' => 4]);
    ($this->price)($item, 2000);
    $this->player->favoriteItems()->attach($item);

    $this->getJson('/items/'.$item->id.'/calculate-recursive?server_id='.$this->server->id)
        ->assertOk()->assertJsonPath('craftCost', 1100)->assertJsonPath('craftTree.totalCost', 1100);
    $this->get('/favorites')->assertInertia(fn (Assert $page) => $page
        ->where('favorites.0.craft_cost', 1100)->where('favorites.0.savings', 900));
    $this->get('/calculator?profession=Sculpteur')->assertInertia(fn (Assert $page) => $page
        ->where('profitableRecipes.0.cost', 1100)->where('profitableRecipes.0.profit', 900));
});

it('does not count missing ingredients, circular recipes or empty recipes as free crafts', function () {
    $item = Item::create(['dofusdb_id' => 2, 'name' => 'Boucle']);
    $other = Item::create(['dofusdb_id' => 3, 'name' => 'Ressource']);
    $recipe = $item->recipe()->create(['profession' => 'Bijoutier']);
    $path = '/items/'.$item->id.'/calculate-recursive?server_id='.$this->server->id;
    $this->getJson($path)->assertOk()->assertJsonPath('craftCost', null)->assertJsonPath('craftTree.totalCost', null);

    $recipe->ingredients()->attach($this->ingredient, ['quantity' => 1]);
    $recipe->ingredients()->attach($other, ['quantity' => 2]);
    $this->getJson($path)->assertOk()->assertJsonPath('craftCost', null)->assertJsonPath('craftTree.totalCost', null);

    $other->recipe()->create(['profession' => 'Bijoutier'])->ingredients()->attach($item, ['quantity' => 1]);
    $this->getJson($path)->assertOk()->assertJsonPath('craftCost', null);
    $this->get('/calculator?profession=Bijoutier')->assertInertia(fn (Assert $page) => $page->has('profitableRecipes', 0));
});

it('compares whole batches and uses the same quantities on item pages, in favorites and for profitability', function () {
    $base = Item::create(['dofusdb_id' => 2, 'name' => 'Planche']);
    $base->recipe()->create(['profession' => 'Bûcheron', 'quantity_produced' => 2])
        ->ingredients()->attach($this->ingredient, ['quantity' => 1]);
    ($this->price)($base, 75);
    $item = Item::create(['dofusdb_id' => 3, 'name' => 'Quatre flèches']);
    $item->recipe()->create(['profession' => 'Sculpteur', 'quantity_produced' => 4])
        ->ingredients()->attach($base, ['quantity' => 3]);
    ($this->price)($item, 75);
    $this->player->favoriteItems()->attach($item);

    $path = '/items/'.$item->id.'/calculate-recursive?server_id='.$this->server->id;
    $this->getJson($path)->assertOk()
        ->assertJsonPath('craftCost', 200)->assertJsonPath('directPrice', 75)
        ->assertJsonPath('bestOption', 'craft')->assertJsonPath('craftTree.ingredients.0.craftCount', 2)
        ->assertJsonPath('craftTree.ingredients.0.totalPrice', 200);
    $this->getJson($path.'&crafts=2')->assertOk()
        ->assertJsonPath('craftCost', 300)->assertJsonPath('craftTree.ingredients.0.quantity', 6)
        ->assertJsonPath('craftTree.ingredients.0.craftCount', 3)
        ->assertJsonPath('craftTree.ingredients.0.craftTree.ingredients.0.quantity', 3);
    $this->getJson($path.'&crafts=0')->assertUnprocessable();
    $this->getJson($path.'&crafts=100000')->assertUnprocessable();
    $this->get('/favorites')->assertInertia(fn (Assert $page) => $page
        ->where('favorites.0.item.recipe.quantity_produced', 4)
        ->where('favorites.0.craft_cost', 200)->where('favorites.0.direct_price', 300)
        ->where('favorites.0.best_option', 'craft')->where('favorites.0.savings', 100)
        ->where('favorites.0.craft_tree.0.craft_count', 2)
        ->where('favorites.0.craft_tree.0.subtree.0.quantity', 2));
    $this->get('/calculator?profession=Sculpteur')->assertInertia(fn (Assert $page) => $page
        ->where('profitableRecipes.0.recipe.quantity_produced', 4)
        ->where('profitableRecipes.0.cost', 200)->where('profitableRecipes.0.profit', 100));

    $base->prices()->update(['price' => 60]);
    $this->getJson($path)->assertOk()->assertJsonPath('craftCost', 180)
        ->assertJsonPath('craftTree.ingredients.0.usedMethod', 'buy');
    $this->getJson($path.'&crafts=2')->assertOk()->assertJsonPath('craftCost', 300)
        ->assertJsonPath('craftTree.ingredients.0.usedMethod', 'craft');
});

it('shows only public prices and the current server’s non-rejected trend in the market and catalog', function () {
    $product = Item::create(['dofusdb_id' => 4, 'name' => 'Bottes de bois']);
    $product->recipe()->create(['profession' => 'Cordonnier'])
        ->ingredients()->attach($this->ingredient, ['quantity' => 2]);
    ($this->price)($product, 240);
    $this->put('/prices/item-preference', [
        'item_id' => $this->ingredient->id, 'server_id' => $this->server->id, 'price_mode' => 'personal',
    ]);
    $this->post('/prices', [
        'item_id' => $this->ingredient->id, 'server_id' => $this->server->id, 'price_mode' => 'personal', 'price' => 40,
    ]);
    $other = Server::create(['name' => 'Autre', 'slug' => 'autre']);
    foreach (range(1, 15) as $index) {
        $product->priceHistories()->create([
            'price' => 220 + $index, 'server_id' => $index === 14 ? $other->id : $this->server->id,
            'created_by' => $this->player->id, 'rejected_at' => $index === 13 ? now() : null,
        ]);
    }

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('recentPrices.0.item.id', $product->id)
        ->where('recentPrices.0.cost', 200)
        ->where('recentPrices.0.trend', [...range(222, 232), 235])
        ->missing('recentPrices.0.item.prices')
        ->missing('recentPrices.0.recipe.ingredients'));
    $this->get('/items?search=Bottes')->assertInertia(fn (Assert $page) => $page
        ->where('items.data.0.cost', 200)->where('items.data.0.market_price', 240)
        ->missing('items.data.0.prices')->missing('items.data.0.recipe.ingredients'));
    $this->getJson('/items/'.$product->id.'/calculate-recursive?server_id='.$this->server->id)
        ->assertOk()->assertJsonPath('craftCost', 80);
});
