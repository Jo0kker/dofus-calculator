{{-- Le secours doit rester lisible même si la base ou les ressources Vite sont indisponibles. --}}
@php
    $code = (int) $__env->yieldContent('code');
    [$title, $detail] = match ($code) {
        401 => ['Connexion requise', 'Connectez-vous pour accéder à cette page.'],
        403 => ['Accès refusé', 'Votre compte ne permet pas d’ouvrir cette page.'],
        404 => ['Page introuvable', 'Le lien a changé ou cet objet ne figure plus dans le catalogue.'],
        419 => ['Session expirée', 'Actualisez la page d’origine avant de recommencer.'],
        429 => ['Trop de demandes', 'Patientez un instant avant de réessayer.'],
        503 => ['Site en maintenance', 'Revenez dans quelques instants.'],
        default => ['Une erreur est survenue', 'La demande n’a pas pu aboutir. Réessayez dans quelques instants.'],
    };
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Dofus Calculator</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        body { margin: 0; color: #172f2b; background: #faf8f0; font: 1.08rem/1.5 system-ui, sans-serif; }
        main { width: min(90%, 36rem); margin: 15vh auto 3rem; }
        a { color: #0e604e; font-weight: 650; }
        .brand { display: flex; align-items: center; gap: .65rem; margin-bottom: 3rem; color: inherit; text-decoration: none; font: bold 1.35rem Georgia, serif; }
        em { color: #0e604e; }
        h1 { font: bold clamp(2.2rem, 7vw, 3.8rem)/1.04 Georgia, serif; letter-spacing: -.03em; margin: .6rem 0 1rem; }
        p { color: #44574e; margin: 0 0 1.7rem; }
        form { display: flex; gap: .4rem; margin-bottom: 1.5rem; }
        input, button { font: inherit; font-size: 1rem; border: 1px solid #94a196; border-radius: .65rem; padding: .8rem; }
        input { flex: 1; min-width: 0; }
        button { color: white; background: #123f35; border-color: #123f35; cursor: pointer; }
    </style>
</head>
<body>
    <main>
        <a class="brand" href="/"><img src="/favicon.svg" width="32" height="32" alt=""><span>Dofus <em>Calculator</em></span></a>
        <strong>Erreur {{ $code }}</strong>
        <h1>{{ $title }}</h1>
        <p>{{ $detail }}</p>
        @if ($code === 404)
            <form action="/items" method="get" role="search">
                <input type="search" name="search" maxlength="100" aria-label="Objet ou ressource" placeholder="Objet ou ressource…">
                <button>Rechercher</button>
            </form>
        @endif
        @if ($code === 401)
            <a href="/login">Se connecter</a>
        @else
            <a href="/">Retour à l’accueil</a>
        @endif
    </main>
</body>
</html>
