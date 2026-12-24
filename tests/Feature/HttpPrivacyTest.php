<?php

use App\Models\ApiLog;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

it('uses a branded title and a fresh script nonce on application pages', function () {
    if (Vite::isRunningHot()) {
        $this->markTestSkipped('Le serveur Vite de développement utilise sa propre politique.');
    }

    config(['app.name' => 'Laravel', 'inertia.ssr.enabled' => false]);
    $page = $this->get('/')->assertOk()->assertSee('<title inertia>Dofus Calculator</title>', false);
    $policy = $page->headers->get('Content-Security-Policy');
    expect($policy)->toContain("script-src 'self' 'nonce-")->not->toContain('unsafe-inline');
    $page->assertSee('nonce="'.Vite::cspNonce().'"', false);

    $next = $this->get('/items')->assertOk();
    expect($next->headers->get('Content-Security-Policy'))->not->toBe($policy);
    $this->getJson('/items/suggestions?search=ab')->assertHeaderMissing('Content-Security-Policy');
});

it('keeps access credentials and nested fields out of API monitoring data', function () {
    $this->getJson('/api/servers?access_token=secret&password=hidden&include[nested]=hidden&page=2')
        ->assertOk();
    expect(ApiLog::latest('id')->firstOrFail()->request_data)->toBe(['page' => '2']);
});

it('ignores forwarding headers from an untrusted public address', function () {
    config(['trustedproxy.proxies' => '172.18.0.0/16']);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
        ->withHeaders(['X-Forwarded-For' => '192.0.2.1', 'X-Forwarded-Proto' => 'https'])
        ->getJson('/api/servers')->assertOk();
    expect(ApiLog::latest('id')->firstOrFail()->ip_address)->toBe('203.0.113.42');
});

it('recognizes HTTPS and the visitor address behind the configured proxy', function () {
    config(['trustedproxy.proxies' => '172.18.0.0/16']);
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.12'])
        ->withHeaders(['X-Forwarded-For' => '192.0.2.1', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443']);
    $this->getJson('/api/servers')->assertOk();
    expect(ApiLog::latest('id')->firstOrFail()->ip_address)->toBe('192.0.2.1');
    $this->get('http://calculateur.test/')->assertInertia(fn ($page) => $page->where('ziggy.location', 'https://calculateur.test'));
});

it('returns a new API key once outside of page history and scopes revocation to its owner', function () {
    $owner = User::factory()->create();
    $anotherUser = User::factory()->create();

    $creation = $this->actingAs($owner)->postJson('/api-tokens', ['name' => 'Inventaire'])
        ->assertCreated()->assertJsonStructure(['token']);
    expect($creation->headers->get('Cache-Control'))->toContain('no-store');
    $token = $owner->tokens()->sole();
    expect($token->abilities)->toBe(['read']);

    $this->get('/api-tokens')->assertOk()->assertDontSee($creation->json('token'))
        ->assertInertia(fn ($page) => $page->has('tokens', 1)
            ->missing('tokens.0.token')->missing('tokens.0.tokenable_id')->missing('newToken'));
    $this->postJson('/api-tokens', ['name' => 'Inventaire', 'abilities' => ['*']])->assertUnprocessable();
    $this->actingAs($anotherUser)->delete('/api-tokens/'.$token->id)->assertRedirect();
    expect($owner->tokens()->count())->toBe(1);
    $this->actingAs($owner)->delete('/api-tokens/'.$token->id)->assertRedirect();
    expect($owner->tokens()->count())->toBe(0);
});

it('provides a branded recovery page and keeps JSON errors for applications', function () {
    config(['app.debug' => false]);
    $this->get('/page-absente')->assertNotFound()
        ->assertSee('Page introuvable · Dofus Calculator')
        ->assertSee('action="/items"', false)
        ->assertDontSee('Laravel');
    $this->getJson('/page-absente')->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});
