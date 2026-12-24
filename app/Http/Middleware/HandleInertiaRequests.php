<?php

namespace App\Http\Middleware;

use App\Models\Server;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $servers = Server::query()
            ->selectable()
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        // Les contrôleurs et les composants doivent lire le même serveur, y compris
        // au premier chargement ou si le serveur enregistré a été désactivé.
        $selected = $servers->find($request->user()?->server_id)
            ?? $servers->find($request->session()->get('selected_server_id'))
            ?? $servers->first();
        $request->session()->put('selected_server_id', $selected?->id);

        // Au retour navigateur, ne pas rejouer le prix d’un autre serveur ni
        // les données d’un compte déconnecté. Web Crypto exige un contexte sûr.
        $secureContext = $request->isSecure() || in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true);
        Inertia::encryptHistory($secureContext);
        if ($secureContext && $request->isMethod('GET')) {
            $context = [$request->user()?->id, $selected?->id];
            if ($request->session()->get('catalog_context') !== $context) {
                Inertia::clearHistory();
                $request->session()->put('catalog_context', $context);
            }
        }

        return [
            ...parent::share($request),
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'servers' => $servers,
            'selected_server_id' => $selected?->id,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
