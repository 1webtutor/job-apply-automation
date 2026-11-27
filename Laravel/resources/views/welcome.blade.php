@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'JobPilot AI',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'description' => 'A human-reviewed workspace for organizing job applications, resumes, interviews, and answer suggestions.',
        'url' => route('home'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="JobPilot AI helps you organize applications, manage resume versions, and keep your job search moving with human-reviewed AI suggestions.">
    <meta name="theme-color" content="#111827">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="JobPilot AI">
    <meta property="og:title" content="JobPilot AI — Your job search, in control">
    <meta property="og:description" content="Keep your job pipeline, resumes, interview dates, and approved answer library together.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('images/jobpilot-og.svg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="JobPilot AI — Your job search, in control">
    <meta name="twitter:description" content="Keep your job pipeline, resumes, interview dates, and approved answer library together.">
    <meta name="twitter:image" content="{{ asset('images/jobpilot-og.svg') }}">
    <script type="application/ld+json">@json($schema, JSON_UNESCAPED_SLASHES)</script>
    <title>{{ config('app.name', 'JobPilot AI') }} — Your job search, in control</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-950 font-sans text-white antialiased">
    <header class="mx-auto flex max-w-7xl items-center justify-between px-6 py-6">
        <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight">JobPilot <span class="text-indigo-400">AI</span></a>
        <nav aria-label="Main navigation" class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('public.features') }}" class="px-2 py-2 text-sm text-slate-300 hover:text-white">Features</a>
            <a href="{{ route('public.pricing') }}" class="px-2 py-2 text-sm text-slate-300 hover:text-white">Pricing</a>
            <a href="{{ route('public.faq') }}" class="px-2 py-2 text-sm text-slate-300 hover:text-white">FAQ</a>
            <a href="{{ route('public.blog') }}" class="px-2 py-2 text-sm text-slate-300 hover:text-white">Blog</a>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold hover:bg-indigo-400">Open dashboard</a>
            @else
                <a href="{{ route('login') }}" class="px-3 py-2 text-sm text-slate-300 hover:text-white">Log in</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold hover:bg-indigo-400">Create account</a>
            @endauth
        </nav>
    </header>

    <main>
        <section class="mx-auto grid max-w-7xl gap-12 px-6 py-20 lg:grid-cols-[1.2fr_.8fr] lg:items-center lg:py-28">
            <div>
                <p class="inline-flex rounded-full border border-indigo-400/30 bg-indigo-400/10 px-3 py-1 text-sm text-indigo-200">A calmer, clearer job search</p>
                <h1 class="mt-6 max-w-3xl text-5xl font-semibold leading-tight tracking-tight sm:text-6xl">Every application.<br><span class="text-indigo-300">One place.</span></h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-slate-300">Keep your job pipeline, resumes, interview dates, and approved answer library together. Get useful suggestions without handing over the final decision.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-500 px-5 py-3 font-semibold hover:bg-indigo-400">Go to dashboard</a>
                    @else
                        <a href="{{ route('register') }}" class="rounded-lg bg-indigo-500 px-5 py-3 font-semibold hover:bg-indigo-400">Get started</a>
                        <a href="{{ route('login') }}" class="rounded-lg border border-slate-700 px-5 py-3 font-semibold text-slate-200 hover:bg-slate-900">Log in</a>
                    @endauth
                </div>
                <p class="mt-4 text-sm text-slate-400">No automatic applications. You stay in control of every answer and submission.</p>
            </div>
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl shadow-indigo-950/30">
                <p class="text-sm font-medium text-slate-400">Your pipeline at a glance</p>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    @foreach ([['Saved', 'Keep roles worth a closer look'], ['Applied', 'Track each job and source link'], ['Interviews', 'Stay ready for every round'], ['Offers', 'See progress without spreadsheets']] as [$title, $description])
                        <article class="rounded-xl border border-slate-800 bg-slate-950/70 p-4">
                            <h2 class="font-semibold">{{ $title }}</h2>
                            <p class="mt-2 text-sm leading-6 text-slate-400">{{ $description }}</p>
                        </article>
                    @endforeach
                </div>
                <div class="mt-4 rounded-xl border border-indigo-400/20 bg-indigo-400/10 p-4 text-sm leading-6 text-indigo-100">
                    AI answer suggestions require approval. Private candidate details and documents stay within your workspace.
                </div>
            </div>
        </section>

        <section class="border-y border-slate-800 bg-slate-900/50">
            <div class="mx-auto grid max-w-7xl gap-8 px-6 py-12 md:grid-cols-3">
                <article><h2 class="font-semibold">Track the full journey</h2><p class="mt-2 text-sm leading-6 text-slate-400">Save roles, log applications, add notes, and open the original job link when you want to check for updates.</p></article>
                <article><h2 class="font-semibold">Keep documents organized</h2><p class="mt-2 text-sm leading-6 text-slate-400">Store private resume versions, cover letters, and certificates in one searchable vault.</p></article>
                <article><h2 class="font-semibold">Human review first</h2><p class="mt-2 text-sm leading-6 text-slate-400">Answers are suggestions, not submissions. Review uncertain details and make every final decision yourself.</p></article>
            </div>
        </section>
    </main>

    <footer class="mx-auto flex max-w-7xl flex-wrap justify-between gap-3 px-6 py-8 text-sm text-slate-500">
        <span>© {{ now()->year }} JobPilot AI</span>
        <nav aria-label="Footer navigation" class="flex flex-wrap gap-4">
            <a href="{{ route('public.about') }}" class="hover:text-white">About</a>
            <a href="{{ route('public.contact') }}" class="hover:text-white">Contact</a>
            <a href="{{ route('public.privacy') }}" class="hover:text-white">Privacy</a>
            <a href="{{ route('public.terms') }}" class="hover:text-white">Terms</a>
            <a href="{{ route('public.cookies') }}" class="hover:text-white">Cookies</a>
            <a href="{{ route('public.refunds') }}" class="hover:text-white">Refunds</a>
        </nav>
    </footer>
</body>
</html>
