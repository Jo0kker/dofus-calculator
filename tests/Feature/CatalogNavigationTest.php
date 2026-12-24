<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\Server;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->kourial = Server::create(['name' => 'Kourial', 'slug' => 'kourial', 'display_order' => 1]);
    $this->draco = Server::create(['name' => 'Draconiros', 'slug' => 'draconiros', 'display_order' => 2]);
    $this->player = User::factory()->create();
    $this->item = Item::create([
        'dofusdb_id' => 2469,
        'name' => 'Gelano',
        'level' => 60,
        'type' => 'Anneau',
        'metadata' => ['large' => true],
    ]);

    foreach ([$this->kourial->id => 62000, $this->draco->id => 48900] as $server => $price) {
        ItemPrice::create([
            'server_id' => $server,
            'item_id' => $this->item->id,
            'price' => $price,
            'status' => ItemPrice::STATUS_APPROVED,
            'created_by' => $this->player->id,
        ]);
    }
});

it('keeps the guest server across the home page, suggestions, results and item', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('selected_server_id', $this->kourial->id)
        ->where('recentPrices.0.price', 62000)
        ->missing('recentPrices.0.created_by'));

    $this->from('/')->post('/server/select', ['server_id' => $this->draco->id])
        ->assertRedirect('/')->assertSessionHas('selected_server_id', $this->draco->id);

    $this->getJson('/items/suggestions?search=gELa')
        ->assertOk()->assertJsonPath('server_id', $this->draco->id)
        ->assertJsonPath('items.0.market_price', 48900)
        ->assertJsonMissingPath('items.0.metadata')
        ->assertJsonMissingPath('items.0.prices');

    $this->get('/items?search=GELANO')->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 1)->where('items.data.0.market_price', 48900));

    $this->get('/items/'.$this->item->id)->assertInertia(fn (Assert $page) => $page
        ->where('selected_server_id', $this->draco->id)
        ->has('item.prices', 1)->where('item.prices.0.price', 48900)
        ->missing('item.prices.0.created_by')->missing('item.prices.0.user.id')
        ->missing('item.metadata.large')->missing('servers.0.created_at'));

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('recentPrices.0.price', 48900));
});

it('limits the shortlist and ranks literal accent-insensitive matches first', function () {
    foreach (['Grande épée', 'Épée en bois', 'Épée', 'Épée fine', 'Épée lourde', 'Épée dorée', 'Épée rose', 'Épée rouge'] as $i => $name) {
        Item::create(['dofusdb_id' => 3000 + $i, 'name' => $name]);
    }

    $this->getJson('/items/suggestions?search=EPEE')->assertOk()
        ->assertJsonCount(6, 'items')->assertJsonPath('items.0.name', 'Épée')
        ->assertJsonPath('items.0.market_price', null);
    $this->get('/items?search=EpEe')->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 8)->where('items.data.0.name', 'Épée'));
    $this->getJson('/items/suggestions?search=%25_')->assertOk()->assertJsonCount(0, 'items');
    $this->getJson('/items/suggestions?search=x')->assertUnprocessable();
    $this->getJson('/items/suggestions?search[]=ab')->assertUnprocessable();
    $this->getJson('/items/suggestions?search='.str_repeat('x', 101))->assertUnprocessable();
});

it('matches French ligatures and straight or curly apostrophes', function () {
    $this->item->update(['name' => 'Œil d’Émeraude']);
    $this->getJson('/items/suggestions?'.http_build_query(['search' => "oeil d'eme"]))
        ->assertOk()->assertJsonPath('items.0.id', $this->item->id);

    $this->item->update(['name' => "Coeur d'Amakna"]);
    $this->get('/items?'.http_build_query(['search' => 'Cœur d’amakna']))
        ->assertInertia(fn (Assert $page) => $page->where('items.data.0.id', $this->item->id));
});

it('preserves search, type and level when paging through results', function () {
    foreach (range(1, 21) as $id) {
        Item::create(['dofusdb_id' => $id, 'name' => "Anneau $id", 'level' => 30, 'type' => 'Anneau']);
    }
    $this->get('/items?search=anneau&type=Anneau&min_level=20')->assertInertia(fn (Assert $page) => $page
        ->where('items.total', 21)
        ->where('items.next_page_url', function ($url) {
            parse_str(parse_url($url, PHP_URL_QUERY), $query);

            return $query['page'] === '2' && $query['search'] === 'anneau'
                && $query['min_level'] === '20' && $query['type'] === 'Anneau';
        }));
});

it('prefers the account server, saves changes and never publishes unapproved or personal prices', function () {
    $this->player->update(['server_id' => $this->draco->id]);
    $this->actingAs($this->player)->withSession(['selected_server_id' => $this->kourial->id])
        ->getJson('/items/suggestions?search=gel')->assertJsonPath('items.0.market_price', 48900);

    $this->post('/server/select', ['server_id' => $this->kourial->id])->assertRedirect();
    expect($this->player->fresh()->server_id)->toBe($this->kourial->id);

    $this->post('/prices', ['item_id' => $this->item->id, 'server_id' => $this->kourial->id, 'price' => 7000, 'price_mode' => 'personal'])->assertSessionHasNoErrors();
    $this->getJson('/items/suggestions?search=gel')->assertJsonPath('items.0.market_price', 62000);
    $this->item->prices()->where('server_id', $this->kourial->id)->update(['status' => ItemPrice::STATUS_PENDING_REVIEW]);
    $this->getJson('/items/suggestions?search=gel')->assertJsonPath('items.0.market_price', null);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('recentPrices', 0));
});

it('falls back from unavailable servers and avoids mixing prices without a server', function () {
    $this->kourial->update(['is_active' => false]);
    $this->player->update(['server_id' => $this->kourial->id]);
    $this->actingAs($this->player)->get('/items/'.$this->item->id)
        ->assertInertia(fn (Assert $page) => $page->where('selected_server_id', $this->draco->id)
            ->where('item.prices.0.price', 48900));
    $this->postJson('/server/select', ['server_id' => $this->kourial->id])->assertUnprocessable();
    $this->draco->update(['is_temporary' => true]);
    $this->postJson('/server/select', ['server_id' => $this->draco->id])->assertUnprocessable();
    $this->get('/items/'.$this->item->id)->assertInertia(fn (Assert $page) => $page
        ->where('selected_server_id', null)->has('item.prices', 0));
});

it('only opens the optional workspace for accounts that enabled it', function () {
    $this->get('/bureau')->assertRedirect(route('login'));
    $this->actingAs($this->player)->get('/bureau')->assertForbidden();
    $this->player->update(['interface_mode' => 'desktop']);
    $this->get('/bureau')->assertInertia(fn (Assert $page) => $page->component('Desktop'));
    $this->get('/items')->assertInertia(fn (Assert $page) => $page->component('Items/Index'));
});

it('invalidates cached pages after switching servers or profiles', function () {
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];
    $this->get('/', $headers)->assertOk()->assertJsonPath('encryptHistory', true);
    $this->get('/items', $headers)->assertOk()->assertJsonPath('clearHistory', false);
    $this->from('/items')->post('/server/select', ['server_id' => $this->draco->id]);
    $this->get('/items', $headers)->assertOk()->assertJsonPath('clearHistory', true);
    $this->get('/items', $headers)->assertOk()->assertJsonPath('clearHistory', false);
    $this->actingAs($this->player)->get('/items', $headers)->assertOk()->assertJsonPath('clearHistory', true);
});

it('applies the same server and name matching to workspace tools', function () {
    $this->player->update(['interface_mode' => 'desktop', 'server_id' => $this->kourial->id]);
    $this->kourial->update(['is_active' => false]);
    $this->item->update(['name' => 'Épée en gelée']);
    $this->actingAs($this->player)->getJson('/desktop/api/items?search=gelee')
        ->assertOk()->assertJsonPath('items.0.id', $this->item->id);
    $this->getJson('/desktop/api/items/'.$this->item->id)
        ->assertOk()->assertJsonPath('item.prices.0.price', 48900);
    $this->draco->update(['is_active' => false]);
    $this->getJson('/desktop/api/items/'.$this->item->id)->assertOk()->assertJsonCount(0, 'item.prices');
});

it('only calculates costs on an active permanent server', function () {
    $path = '/items/'.$this->item->id.'/calculate-recursive';
    $this->getJson($path.'?server_id[]=1')->assertBadRequest();
    $this->kourial->update(['is_temporary' => true]);
    $this->getJson($path.'?server_id='.$this->kourial->id)->assertNotFound()->assertJsonPath('error', 'Server not found');
});

it('refreshes only approved watchlist prices when the desktop server changes', function () {
    $path = '/desktop/api/prices?ids[]='.$this->item->id;
    $this->getJson($path)->assertUnauthorized();
    $this->actingAs($this->player)->getJson($path)->assertForbidden();
    $this->player->update(['interface_mode' => 'desktop']);
    $this->getJson($path)->assertOk()->assertJsonPath('items.0.market_price', 62000)
        ->assertJsonMissingPath('items.0.metadata')->assertJsonMissingPath('items.0.created_by');
    $this->post('/server/select', ['server_id' => $this->draco->id]);
    $this->getJson($path)->assertOk()->assertJsonPath('server_id', $this->draco->id)
        ->assertJsonPath('items.0.market_price', 48900);
    $this->item->prices()->where('server_id', $this->draco->id)->update(['status' => ItemPrice::STATUS_PENDING_REVIEW]);
    $this->getJson($path)->assertJsonPath('items.0.market_price', null);
    $this->getJson('/desktop/api/prices?ids=oops')->assertUnprocessable();
    $this->getJson('/desktop/api/prices?'.http_build_query(['ids' => range(1, 101)]))->assertUnprocessable();
});
