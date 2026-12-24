<?php

use App\Http\Controllers\Admin\AdminCommandController;
use App\Http\Controllers\Admin\ApiMonitoringController;
use App\Http\Controllers\Admin\OAuthApplicationController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\Desktop\DesktopApiTokenController;
use App\Http\Controllers\Desktop\DesktopFavoriteController;
use App\Http\Controllers\Desktop\DesktopItemController;
use App\Http\Controllers\Developer\OAuthApplicationController as DeveloperOAuthApplicationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\PriceController;
use App\Http\Controllers\PriceReportController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Passport;

Route::get('/.well-known/oauth-authorization-server', function () {
    return response()->json([
        'issuer' => rtrim(config('app.url'), '/'),
        'authorization_endpoint' => url('/oauth/authorize'),
        'token_endpoint' => url('/oauth/token'),
        'grant_types_supported' => ['authorization_code', 'refresh_token'],
        'response_types_supported' => ['code'],
        'token_endpoint_auth_methods_supported' => ['none', 'client_secret_basic', 'client_secret_post'],
        'code_challenge_methods_supported' => ['S256'],
        'scopes_supported' => Passport::scopeIds(),
    ]);
})->name('oauth.metadata');

Route::get('/.well-known/apple-app-site-association', function () {
    return response()->json([
        'applinks' => [
            'apps' => [],
            'details' => [[
                'appIDs' => ['RMWD6LMQD7.com.air24.dofuscalculator'],
                'components' => [[
                    '/' => '/auth/callback',
                    'comment' => 'Retour OAuth de Dofus Calculator sur iOS',
                ]],
            ]],
        ],
        'webcredentials' => [
            'apps' => ['RMWD6LMQD7.com.air24.dofuscalculator'],
        ],
    ])->header('Cache-Control', 'public, max-age=3600');
})->name('apple-app-site-association');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/support', fn () => inertia('Help', [
    'title' => 'Assistance',
    'content' => view('legal.support')->render(),
]))->name('support');
Route::get('/account-deletion', fn () => inertia('Help', [
    'title' => 'Supprimer mon compte',
    'content' => view('legal.account-deletion')->render(),
]))->name('account-deletion');
Route::get('/account-deletion/start', fn () => redirect()->route('profile.show'))
    ->middleware('auth')
    ->name('account-deletion.start');

// Public routes - accessible without authentication
Route::get('/items', [ItemController::class, 'index'])->name('items.index');
Route::get('/items/suggestions', [ItemController::class, 'suggestions'])
    ->middleware('throttle:120,1')->name('items.suggestions');
Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
Route::get('/items/{item}/calculate-recursive', [ItemController::class, 'calculateRecursiveCost'])->name('items.calculate-recursive');

// Server selection - accessible without authentication
Route::post('/server/select', [ServerController::class, 'select'])->name('server.select');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    Route::get('/bureau', function (Request $request) {
        abort_unless($request->user()->interface_mode === 'desktop', 403);

        return inertia('Desktop');
    })->name('desktop.index');

    // Desktop-only native workspace API (used only by the desktop interface mode).
    Route::prefix('desktop/api')->name('desktop.api.')->group(function () {
        Route::get('/prices', [DesktopItemController::class, 'prices'])->name('prices');
        Route::get('/items', [DesktopItemController::class, 'index'])->name('items.index');
        Route::get('/items/{item}', [DesktopItemController::class, 'show'])->name('items.show');
        Route::get('/favorites', [DesktopFavoriteController::class, 'index'])->name('favorites.index');
        Route::post('/favorites/{item}', [DesktopFavoriteController::class, 'store'])->name('favorites.store');
        Route::delete('/favorites/{item}', [DesktopFavoriteController::class, 'destroy'])->name('favorites.destroy');
        Route::get('/api-tokens', [DesktopApiTokenController::class, 'index'])->name('api-tokens.index');
        Route::post('/api-tokens', [DesktopApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('/api-tokens/{token}', [DesktopApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
    });

    // Calculator routes
    Route::get('/calculator', [CalculatorController::class, 'index'])->name('calculator.index');
    Route::get('/calculator/recipe/{recipe}', [CalculatorController::class, 'show'])->name('calculator.show');

    // Price management routes
    Route::post('/prices', [PriceController::class, 'store'])->name('prices.store');
    Route::post('/prices/bulk', [PriceController::class, 'bulkUpdate'])->name('prices.bulk');
    Route::put('/prices/item-preference', [PriceController::class, 'updateItemPreference'])->name('prices.item-preference');

    // Price reporting routes
    Route::post('/prices/{itemPrice}/report', [PriceReportController::class, 'store'])->name('prices.report');

    // Favorites routes
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{item}/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::delete('/favorites/{item}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

    // API Token routes
    Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');

    // Third-party OAuth applications owned by the signed-in user.
    Route::get('/developer/applications', [DeveloperOAuthApplicationController::class, 'index'])->name('developer.oauth-applications.index');
    Route::post('/developer/applications', [DeveloperOAuthApplicationController::class, 'store'])->name('developer.oauth-applications.store');
    Route::put('/developer/applications/{oauthApplication}', [DeveloperOAuthApplicationController::class, 'update'])->name('developer.oauth-applications.update');
    Route::delete('/developer/applications/{oauthApplication}', [DeveloperOAuthApplicationController::class, 'destroy'])->name('developer.oauth-applications.destroy');

    // Moderation routes (for admins/moderators)
    Route::middleware(['can:moderate'])->group(function () {
        Route::get('/moderation', [ModerationController::class, 'index'])->name('moderation.index');
        Route::post('/moderation/{itemPrice}/approve', [ModerationController::class, 'approve'])->name('moderation.approve');
        Route::post('/moderation/{itemPrice}/reject', [ModerationController::class, 'reject'])->name('moderation.reject');

        // Price reports moderation
        Route::get('/moderation/reports', [PriceReportController::class, 'index'])->name('moderation.reports');
        Route::post('/moderation/reports/{report}/approve', [PriceReportController::class, 'approve'])->name('moderation.reports.approve');
        Route::post('/moderation/reports/{report}/dismiss', [PriceReportController::class, 'dismiss'])->name('moderation.reports.dismiss');

        // API Monitoring
        Route::get('/admin/api-monitoring', [ApiMonitoringController::class, 'index'])->name('admin.api-monitoring');

    });

    // Admin-only routes
    Route::middleware(['can:admin'])->group(function () {
        Route::get('/admin/oauth-applications', [OAuthApplicationController::class, 'index'])->name('admin.oauth-applications.index');
        Route::post('/admin/oauth-applications/{oauthApplication}/revoke', [OAuthApplicationController::class, 'revoke'])->name('admin.oauth-applications.revoke');
        Route::post('/admin/oauth-applications/{oauthApplication}/restore', [OAuthApplicationController::class, 'restore'])->name('admin.oauth-applications.restore');
        Route::post('/admin/oauth-applications/{oauthApplication}/revoke-tokens', [OAuthApplicationController::class, 'revokeTokens'])->name('admin.oauth-applications.revoke-tokens');
        Route::get('/admin/commands', [AdminCommandController::class, 'index'])->name('admin.commands');
        Route::post('/admin/commands/import-recipes', [AdminCommandController::class, 'importRecipes'])->name('admin.commands.import-recipes');
        Route::get('/admin/commands/import-recipes/status', [AdminCommandController::class, 'importStatus'])->name('admin.commands.import-recipes.status');
    });
});
