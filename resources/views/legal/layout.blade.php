<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') – WorkMate</title>
    <link rel="icon" href="/favicon.png">
    <style>
        :root { color-scheme: light dark; --text:#1f2937; --muted:#6b7280; --bg:#ffffff; --line:#e5e7eb; --accent:#2563eb; }
        @media (prefers-color-scheme: dark) { :root { --text:#e5e7eb; --muted:#9ca3af; --bg:#111827; --line:#374151; --accent:#60a5fa; } }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--bg); color:var(--text); font:16px/1.65 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 760px; margin: 0 auto; padding: 40px 20px 64px; }
        h1 { font-size: 2rem; line-height:1.2; margin: 0 0 4px; }
        h2 { font-size: 1.2rem; margin: 36px 0 8px; padding-top: 16px; border-top: 1px solid var(--line); }
        p, li { margin: 8px 0; }
        ul { padding-left: 22px; }
        .meta { color: var(--muted); margin-bottom: 24px; }
        a { color: var(--accent); }
        nav { display:flex; gap:16px; margin-bottom: 32px; font-size: .95rem; }
        footer { margin-top: 48px; color: var(--muted); font-size: .9rem; }
    </style>
</head>
<body>
<main>
    <nav><strong>WorkMate</strong><a href="{{ route('legal.privacy') }}">Privacy Policy</a><a href="{{ route('legal.terms') }}">Terms &amp; Conditions</a></nav>
    @yield('content')
    <footer>© {{ date('Y') }} SolutionBowl. All rights reserved.</footer>
</main>
</body>
</html>
