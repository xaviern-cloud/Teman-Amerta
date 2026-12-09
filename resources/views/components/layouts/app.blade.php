<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'TemanAmerta - Perlengkapan AMERTA' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;700&family=Syne:wght@700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('amerta-theme');
                const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="storefront flex min-h-screen flex-col bg-amerta-bg text-amerta-navy antialiased">
    <div id="amerta-top-progress" aria-hidden="true"></div>
    <div id="amerta-preloader" aria-hidden="true">
        <span class="inline-block h-2 w-2 rounded-full bg-amerta-primary animate-pulse"></span>
        <span>TemanAmerta</span>
    </div>
    <x-navbar />
    <main class="amerta-page-main relative mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <x-skeletons.page-shell />
        {{ $slot }}
    </main>
    @include('partials.footer')
</body>
</html>
