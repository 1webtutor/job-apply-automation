@php
    $title = $content['title'].' · JobPilot AI';
    $description = $content['description'];
    $canonical = route('public.'.$page);
    $schema = $page === 'faq' ? [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
        ], $content['faqs']),
    ] : [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $title,
        'description' => $description,
        'url' => $canonical,
        'isPartOf' => ['@type' => 'WebSite', 'name' => 'JobPilot AI', 'url' => route('home')],
    ];
@endphp
<x-public-layout :title="$title" :description="$description" :canonical="$canonical" :schema="$schema">
    <section class="max-w-3xl">
        <p class="text-sm font-semibold uppercase tracking-[.2em] text-indigo-300">{{ $content['eyebrow'] }}</p>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">{{ $content['headline'] }}</h1>
        <p class="mt-5 text-lg leading-8 text-slate-300">{{ $content['intro'] }}</p>
    </section>

    @if (str_starts_with($page, 'privacy') || str_starts_with($page, 'terms') || str_starts_with($page, 'cookies') || str_starts_with($page, 'refunds'))
        <p class="mt-8 rounded-xl border border-amber-400/30 bg-amber-400/10 p-4 text-sm leading-6 text-amber-100">
            Draft notice: this page is not a final legal policy. Operator details and jurisdiction-specific legal review are required before commercial launch.
        </p>
    @endif

    @if ($page === 'pricing')
        <section aria-label="Available plans" class="mt-10 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @forelse ($plans as $plan)
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                    <h2 class="text-xl font-semibold">{{ $plan->name }}</h2>
                    <p class="mt-4 text-3xl font-semibold">
                        @if ($plan->key === 'free')
                            $0<span class="text-sm font-normal text-slate-400"> / month</span>
                        @elseif ($plan->monthly_price_cents > 0)
                            ${{ number_format($plan->monthly_price_cents / 100, 0) }}<span class="text-sm font-normal text-slate-400"> / month</span>
                        @else
                            Contact sales
                        @endif
                    </p>
                    <ul class="mt-5 space-y-2 text-sm text-slate-300">
                        @foreach ($plan->limits ?? [] as $metric => $limit)
                            <li>{{ str($metric)->replace('_', ' ')->title() }}: {{ $limit === null ? 'Unlimited' : number_format($limit) }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="mt-6 inline-flex rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-400">Get started</a>
                </article>
            @empty
                <p class="rounded-xl border border-slate-800 bg-slate-900 p-6 text-slate-300">Plan details are being configured. Please check back soon.</p>
            @endforelse
        </section>
    @elseif ($page === 'faq')
        <section class="mt-10 max-w-4xl divide-y divide-slate-800 rounded-2xl border border-slate-800 bg-slate-900 px-6">
            @foreach ($content['faqs'] as $faq)
                <details class="py-5">
                    <summary class="cursor-pointer font-semibold text-white">{{ $faq['question'] }}</summary>
                    <p class="mt-3 leading-7 text-slate-300">{{ $faq['answer'] }}</p>
                </details>
            @endforeach
        </section>
    @elseif ($page === 'blog')
        <section class="mt-10 grid gap-5 md:grid-cols-2">
            @foreach ($posts as $slug => $post)
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                    <p class="text-xs uppercase tracking-wide text-slate-500">{{ \Illuminate\Support\Carbon::parse($post['published_at'])->toFormattedDateString() }}</p>
                    <h2 class="mt-3 text-xl font-semibold"><a href="{{ route('blog.post', $slug) }}" class="hover:text-indigo-300">{{ $post['title'] }}</a></h2>
                    <p class="mt-3 leading-7 text-slate-300">{{ $post['description'] }}</p>
                    <a href="{{ route('blog.post', $slug) }}" class="mt-5 inline-flex text-sm font-semibold text-indigo-300">Read article →</a>
                </article>
            @endforeach
        </section>
    @elseif ($page === 'contact')
        <section class="mt-10 grid gap-8 lg:grid-cols-[.8fr_1.2fr]">
            <article class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                <h2 class="text-xl font-semibold">Reach the JobPilot AI team</h2>
                <p class="mt-3 leading-7 text-slate-300">Send a product or support question. Your contact details and message are stored encrypted for the service operator to review.</p>
                <p class="mt-4 text-sm text-slate-500">Do not include passwords, API keys, or sensitive application information in this form.</p>
            </article>
            <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4 rounded-2xl border border-slate-800 bg-slate-900 p-6">
                @csrf
                <div class="hidden" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
                <label class="block text-sm text-slate-200">Name<input required name="name" maxlength="150" value="{{ old('name') }}" autocomplete="name" class="mt-1 w-full rounded-md border-slate-700 bg-slate-950 text-white"></label>
                <label class="block text-sm text-slate-200">Email<input required type="email" name="email" maxlength="320" value="{{ old('email') }}" autocomplete="email" class="mt-1 w-full rounded-md border-slate-700 bg-slate-950 text-white"></label>
                <label class="block text-sm text-slate-200">Message<textarea required name="message" minlength="10" maxlength="5000" rows="5" class="mt-1 w-full rounded-md border-slate-700 bg-slate-950 text-white">{{ old('message') }}</textarea></label>
                <label class="flex items-start gap-2 text-sm leading-6 text-slate-300"><input required type="checkbox" name="privacy_consent" value="1" class="mt-1 rounded border-slate-600 bg-slate-950 text-indigo-500"><span>I agree that the operator may store and use these details to respond. See the <a href="{{ route('public.privacy') }}" class="underline">draft privacy notice</a>.</span></label>
                <button class="rounded-lg bg-indigo-500 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-400">Send message</button>
            </form>
        </section>
    @else
        <section class="mt-10 grid gap-4 md:grid-cols-2">
            @foreach ($content['sections'] ?? [] as $section)
                <article class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                    <h2 class="text-lg font-semibold">{{ $section['title'] }}</h2>
                    <p class="mt-3 leading-7 text-slate-300">{{ $section['body'] }}</p>
                </article>
            @endforeach
        </section>
    @endif

    @if (! in_array($page, ['faq', 'blog', 'contact', 'privacy', 'terms', 'cookies', 'refunds'], true))
        <aside class="mt-10 rounded-2xl border border-indigo-400/20 bg-indigo-400/10 p-6">
            <h2 class="font-semibold">Your review stays part of the process.</h2>
            <p class="mt-2 text-sm leading-6 text-indigo-100">JobPilot AI helps you organize your search. It does not submit applications or answers automatically.</p>
        </aside>
    @endif
</x-public-layout>
