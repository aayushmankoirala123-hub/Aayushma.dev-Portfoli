<!doctype html>
<html lang="en" class="motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fcfbf8">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @isset($metadata)
        {{ $metadata }}
    @else
        <x-seo />
    @endisset

    {{-- Apply the saved theme before the CSS paints, so dark mode never flashes white. --}}
    <script>
        const page = document.documentElement;
        let theme;
        try {
            theme = localStorage.getItem('aayushman.theme');
        } catch {
            // Storage may be blocked. The system theme still works.
        }
        if (theme === 'light' || theme === 'dark') {
            page.dataset.theme = theme;
        }
        page.classList.toggle('dark', page.dataset.theme
            ? theme === 'dark'
            : matchMedia('(prefers-color-scheme: dark)').matches);
    </script>

    {{-- GitHub Pages ignores _headers. After the theme bootstrap, allow only our own print scripts. --}}
    @isset($onlinePrints)
        <meta http-equiv="Content-Security-Policy" content="script-src 'self'; connect-src '{{ $onlinePrints ? 'self' : 'none' }}'; form-action 'none'; base-uri 'none'; object-src 'none'">
    @endisset
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper font-sans text-ink antialiased selection:bg-marker selection:text-[#141927] motion-safe:transition-colors">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-ink focus:px-5 focus:py-3 focus:text-paper">
        Skip to content
    </a>
    @isset($pageHeader)
        {{ $pageHeader }}
    @else
        <x-header />
    @endisset

    <main id="main" tabindex="-1" class="outline-none">
        {{ $slot }}
    </main>

    @isset($pageFooter)
        {{ $pageFooter }}
    @else
        <x-footer />
    @endisset
    <x-icons />
</body>
</html>
