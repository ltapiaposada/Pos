<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Página no encontrada</title>
    <style>
        :root {
            color-scheme: light dark;
            --background: #eff4f3;
            --surface: #fff;
            --border: #d5e1dd;
            --text: #172b26;
            --muted: #4f625c;
            --accent: #17614d;
            --accent-hover: #104b3b;
            --on-accent: #fff;
            --accent-soft: #e4f3ed;
            --shadow: 0 20px 64px #16382a12;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --background: #111b18;
                --surface: #1a2823;
                --border: #344740;
                --text: #eef8f4;
                --muted: #b6cac2;
                --accent: #9fe2cc;
                --accent-hover: #bcefe0;
                --on-accent: #112a22;
                --accent-soft: #254338;
                --shadow: 0 20px 64px #0003;
            }
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: clamp(1rem, 5vw, 3rem);
            background: var(--background);
            color: var(--text);
            font: 1rem / 1.6 system-ui, sans-serif;
        }

        main {
            width: min(100%, 40rem);
            padding: clamp(1.5rem, 7vw, 4rem);
            border: 1px solid var(--border);
            border-radius: 1.5rem;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .status {
            display: inline-block;
            padding: .25rem .75rem;
            border-radius: .5rem;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: .875rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        h1 {
            margin: 1.25rem 0 .75rem;
            font-size: clamp(2rem, 6vw, 3rem);
            line-height: 1.1;
            letter-spacing: -.04em;
            text-wrap: balance;
        }

        p { margin: 0; color: var(--muted); }

        button {
            margin-top: 1.75rem;
            min-height: 2.75rem;
            padding: .6rem 1.125rem;
            border: 0;
            border-radius: .625rem;
            background: var(--accent);
            color: var(--on-accent);
            cursor: pointer;
            font: inherit;
            font-weight: 650;
        }

        button:hover { background: var(--accent-hover); }
        button:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <span class="status">Error 404</span>
        <h1>Página no encontrada</h1>
        @if (request()->is('/'))
            <p>No encontramos una tienda en esta dirección. Revisa el enlace o pide a la tienda que te comparta su dirección actual.</p>
        @else
            <p>La página que buscas no está disponible. Revisa el enlace o vuelve a la página anterior.</p>
        @endif
        <button type="button" id="go-back" hidden>Volver a la página anterior</button>
    </main>
    <script>
        const backButton = document.getElementById('go-back');
        if (window.history.length > 1) {
            backButton.hidden = false;
            backButton.addEventListener('click', () => window.history.back());
        }
    </script>
</body>
</html>
