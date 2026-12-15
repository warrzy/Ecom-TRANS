<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0F172A">
    <title>Hors connexion — {{ config('brand.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; background: #0f172a; color: #e2e8f0;
               font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; padding: 24px; box-sizing: border-box; }
        main { max-width: 26rem; text-align: center; }
        .logo { font-size: 28px; font-weight: 800; letter-spacing: -0.02em; }
        .logo span { color: #34d399; }
        .signature { display: block; margin-top: 4px; font-size: 11px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: #94a3b8; }
        h1 { margin: 32px 0 8px; font-size: 22px; }
        p { margin: 0 0 24px; line-height: 1.6; color: #cbd5e1; }
        a { display: inline-flex; min-height: 44px; align-items: center; padding: 0 20px; border-radius: 10px; background: #047857; color: #fff; font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 3px solid #34d399; outline-offset: 2px; }
    </style>
</head>
<body>
<main data-testid="offline-page">
    <div class="logo">TRANS<span>PRO</span><small class="signature">{{ config('brand.signature') }}</small></div>
    <h1>Vous êtes hors connexion</h1>
    <p>Cette page n'est pas disponible sans réseau. Vos données ne sont jamais enregistrées sur l'appareil sans votre accord. Reconnectez-vous à Internet puis réessayez.</p>
    <a href="/espace">Réessayer</a>
</main>
</body>
</html>
