{{-- Standalone on purpose: no layout, assets, session or database, so it works while those are down. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="light dark">
    <title>Down for maintenance — HeartLovePics</title>
    <style>
        :root { --bg: #f6f5f3; --surface: #fff; --text: #1c1b1a; --muted: #6b6762; --border: #e4e1dc; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #171615; --surface: #201f1d; --text: #f0ede8; --muted: #a29d96; --border: #34312d; }
        }
        * { box-sizing: border-box; margin: 0; }
        body {
            display: grid; place-items: center; min-height: 100vh; padding: 1.5rem;
            background: var(--bg); color: var(--text);
            font: 16px/1.6 -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif;
        }
        main {
            width: 100%; max-width: 30rem; padding: 2.5rem 2rem; text-align: center;
            background: var(--surface); border: 1px solid var(--border);
        }
        .brand { font-size: 1.375rem; letter-spacing: -0.02em; }
        .brand span { color: var(--muted); }
        h1 { margin-top: 1.75rem; font-size: 1.25rem; font-weight: 650; line-height: 1.3; }
        p { margin-top: 0.75rem; color: var(--muted); }
        .message { color: var(--text); white-space: pre-line; }
    </style>
</head>
<body>
    <main>
        <div class="brand">HeartLove<span>Pics</span></div>
        <h1>We're down for maintenance</h1>
        @if (filled($message))
            <p class="message">{{ $message }}</p>
        @endif
        <p>The site will be back soon. Thanks for your patience.</p>
    </main>
</body>
</html>
