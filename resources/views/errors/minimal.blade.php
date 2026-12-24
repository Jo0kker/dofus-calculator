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
        body { margin: 0; color: #1b2036; background: #eff1f7; font: 1.08rem/1.5 system-ui, sans-serif; }
        main { width: min(90%, 36rem); margin: 15vh auto 3rem; }
        a { color: #384b91; font-weight: 650; }
        .brand { display: flex; align-items: center; gap: .65rem; margin-bottom: 3rem; color: inherit; text-decoration: none; font: 850 1.15rem system-ui, sans-serif; text-transform: uppercase; }
        em { color: #384b91; font-style: normal; }
        h1 { font: 850 clamp(2rem, 7vw, 3.25rem)/1.04 system-ui, sans-serif; letter-spacing: -.03em; margin: .6rem 0 1rem; }
        p { color: #414b65; margin: 0 0 1.7rem; }
        form { display: flex; gap: .4rem; margin-bottom: 1.5rem; }
        input, button { font: inherit; font-size: 1rem; border: 1px solid #a2aac5; border-radius: 6px; padding: .8rem; }
        input { flex: 1; min-width: 0; }
        strong { padding: .2rem .4rem; background: #ffce47; }
        button { color: white; background: #252741; border-color: #252741; cursor: pointer; }
    </style>
</head>
<body>
    <main>
        <a class="brand" href="/"><img src="/favicon.svg" width="58" height="38" alt=""><span>Dofus <em>Calculator</em></span></a>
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
