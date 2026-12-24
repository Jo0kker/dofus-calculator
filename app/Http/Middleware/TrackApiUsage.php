<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use App\Models\OAuthUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackApiUsage
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Stocker la requête pour l'utiliser dans terminate()
        $request->attributes->set('_tracking_start_time', microtime(true));

        return $next($request);
    }

    /**
     * Termine le middleware et log la requête après que la réponse soit envoyée
     * Cela permet de capturer l'utilisateur authentifié par Sanctum ou Passport
     */
    public function terminate(Request $request, Response $response): void
    {
        // Déterminer le nombre d'items affectés
        $itemsAffected = $this->getItemsAffected($request, $response);

        // Récupérer les infos du token si authentifié
        // À ce stade, le guard de la route a déjà authentifié l'utilisateur
        $user = $request->user();
        $tokenName = null;
        $oauthClientId = null;

        if ($user && $request->bearerToken()) {
            if ($user instanceof OAuthUser) {
                $oauthClient = auth('api')->client();
                $oauthClientId = $oauthClient?->getKey();
                $tokenName = $oauthClient?->name ?? 'OAuth2';
            } else {
                $token = $user->tokens()->where('token', hash('sha256', $request->bearerToken()))->first();
                $tokenName = $token?->name;
            }
        }

        // Logger la requête
        try {
            ApiLog::create([
                'user_id' => $user?->id,
                'oauth_client_id' => $oauthClientId,
                'token_name' => $tokenName,
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_data' => $this->sanitizeRequestData($request),
                'response_status' => $response->getStatusCode(),
                'items_affected' => $itemsAffected,
            ]);
        } catch (\Exception $e) {
            // En cas d'erreur de logging, on ne veut pas casser la requête
            logger()->error('Failed to log API usage: '.$e->getMessage());
        }
    }

    /**
     * Récupère les données de la requête en excluant les données sensibles
     */
    private function sanitizeRequestData(Request $request): array
    {
        // Ne journaliser que les paramètres utiles aux statistiques, jamais les jetons
        // ni les listes de prix envoyées par les clients.
        return array_filter($request->only([
            'server_id', 'item_id', 'type', 'level', 'page', 'per_page', 'include',
        ]), 'is_scalar');
    }

    /**
     * Détermine le nombre d'items affectés par la requête
     */
    private function getItemsAffected(Request $request, Response $response): int
    {
        // Pour les requêtes POST sur /api/prices
        if ($request->isMethod('POST') && str_contains($request->path(), 'prices')) {
            $content = json_decode($response->getContent(), true);

            // Si c'est une update en masse
            if (isset($content['data']['updated_count'])) {
                return $content['data']['updated_count'];
            }

            // Si c'est une création simple
            if (isset($content['data'])) {
                return 1;
            }
        }

        // Pour les requêtes GET sur /api/items
        if ($request->isMethod('GET') && str_contains($request->path(), 'items')) {
            $content = json_decode($response->getContent(), true);

            // Liste paginée
            if (isset($content['meta']['total'])) {
                return $content['meta']['total'];
            }

            // Item unique
            if (isset($content['data']['id'])) {
                return 1;
            }
        }

        return 0;
    }
}
