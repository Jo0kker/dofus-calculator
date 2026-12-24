<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Retour vers Dofus Calculator</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: 24px; background: #faf8f0; color: #172f2b; }
        main { width: 100%; max-width: 480px; padding: 30px; border: 1px solid #dedfd3; border-radius: 18px; background: #fffefa; text-align: center; }
        h1 { font-family: Georgia, serif; margin: 0 0 12px; font-size: 1.55rem; }
        p { margin: 0 0 24px; color: #44574e; line-height: 1.55; }
        a { display: block; width: 100%; padding: 14px 18px; border-radius: 10px; background: #123f35; color: #fff; font-weight: 700; text-decoration: none; }
        .hint { margin: 16px 0 0; color: #596961; font-size: .82rem; }
        @media (max-width: 640px) {
            body { padding: 0; background: #fffefa; }
            main { max-width: none; min-height: 100vh; min-height: 100dvh; display: grid; align-content: center; border: 0; border-radius: 0; }
        }
    </style>
</head>
<body>
<main>
    <h1>Connexion terminée</h1>
    <p>Revenez dans l’application pour finaliser la connexion.</p>
    <a id="open-app" href="{{ $callbackUrl }}">Revenir dans Dofus Calculator</a>
    <p class="hint">Cette action ferme la fenêtre sécurisée.</p>
</main>
</body>
</html>
