<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Retour vers Dofus Calculator</title>
    <style>
        :root { color-scheme: light; font-family: ui-sans-serif, system-ui, sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: 24px; background: #eff1f7; color: #1b2036; }
        main { width: 100%; max-width: 480px; padding: 30px; border: 1px solid #d8dce8; border-radius: 9px; background: #fff; text-align: center; }
        h1 { font-family: system-ui, sans-serif; margin: 0 0 12px; font-size: 1.55rem; }
        p { margin: 0 0 24px; color: #414b65; line-height: 1.55; }
        a { display: block; width: 100%; padding: 14px 18px; border-radius: 6px; background: #252741; color: #fff; font-weight: 700; text-decoration: none; }
        .hint { margin: 16px 0 0; color: #566079; font-size: .82rem; }
        @media (max-width: 640px) {
            body { padding: 0; background: #fff; }
            main { max-width: none; min-height: 100vh; min-height: 100dvh; display: grid; align-content: center; border: 0; border-radius: 0; }
        }
    </style>
</head>
<body>
<main>
    <img src="/favicon.svg" alt="" width="58" height="38" style="margin-bottom: 14px">
    <h1>Connexion terminée</h1>
    <p>Revenez dans l’application pour finaliser la connexion.</p>
    <a id="open-app" href="{{ $callbackUrl }}">Revenir dans Dofus Calculator</a>
    <p class="hint">Cette action ferme la fenêtre sécurisée.</p>
</main>
</body>
</html>
