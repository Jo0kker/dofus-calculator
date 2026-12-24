<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- Favicon -->
        <link rel="icon" sizes="32x32" href="/favicon.ico">
        <link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#1a1b2f">

        <script nonce="{{ Vite::cspNonce() }}">
            try {
                document.documentElement.classList.toggle('dark', localStorage.getItem('dc.theme') === 'dark');
            } catch {}
        </script>
        <!-- Scripts -->
        @routes(nonce: Vite::cspNonce())
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
        @unless ($__inertiaSsrResponse)
            <title inertia>Dofus Calculator</title>
        @endunless
    </head>
    <body class="font-sans antialiased">
        @inertia
        @if (! $__inertiaSsrResponse && $page['component'] === 'Help')
            {{-- Les pages d’aide restent accessibles sans JavaScript ni serveur SSR. --}}
            <noscript>
                <main class="wrap prose max-w-3xl py-10">
                    <h1>{{ $page['props']['title'] }}</h1>
                    {!! $page['props']['content'] !!}
                </main>
            </noscript>
        @endif
    </body>
</html>
