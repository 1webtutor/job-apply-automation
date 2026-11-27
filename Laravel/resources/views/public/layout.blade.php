<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#020617">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="JobPilot AI">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ asset('images/jobpilot-og.svg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ asset('images/jobpilot-og.svg') }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @if (isset($schema))
        <script type="application/ld+json">@json($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endif
</head>
<body class="min-h-screen bg-slate-950 font-sans text-white antialiased">
    <header class="border-b border-slate-800">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-8">
            <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight">JobPilot <span class="text-indigo-400">AI</span></a>
            <nav aria-label="Main navigation" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-300">
                <a href="{{ route('public.features') }}" class="hover:text-white">Features</a>
                <a href="{{ route('public.pricing') }}" class="hover:text-white">Pricing</a>
                <a href="{{ route('public.faq') }}" class="hover:text-white">FAQ</a>
                <a href="{{ route('public.blog') }}" class="hover:text-white">Blog</a>
                <a href="{{ route('public.about') }}" class="hover:text-white">About</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-500 px-4 py-2 font-semibold text-white hover:bg-indigo-400">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-white">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-indigo-500 px-4 py-2 font-semibold text-white hover:bg-indigo-400">Get started</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-20">
        @if (session('status'))
            <p role="status" class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-100">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-lg border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
                <p class="font-semibold">Please review the form fields.</p>
                <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-800">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-slate-400 sm:px-8">
            <span>© {{ now()->year }} JobPilot AI · Human review stays in control.</span>
            <nav aria-label="Legal and contact links" class="flex flex-wrap gap-x-4 gap-y-2">
                <a href="{{ route('public.privacy') }}" class="hover:text-white">Privacy</a>
                <a href="{{ route('public.terms') }}" class="hover:text-white">Terms</a>
                <a href="{{ route('public.cookies') }}" class="hover:text-white">Cookies</a>
                <a href="{{ route('public.refunds') }}" class="hover:text-white">Refunds</a>
                <a href="{{ route('public.contact') }}" class="hover:text-white">Contact</a>
            </nav>
        </div>
    </footer>
</body>
</html>
