@php
    $title = $post['title'].' · JobPilot AI';
    $description = $post['description'];
    $canonical = route('blog.post', $slug);
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post['title'],
        'description' => $description,
        'datePublished' => $post['published_at'],
        'mainEntityOfPage' => $canonical,
        'publisher' => ['@type' => 'Organization', 'name' => 'JobPilot AI'],
    ];
@endphp
<x-public-layout :title="$title" :description="$description" :canonical="$canonical" :schema="$schema">
    <article class="mx-auto max-w-3xl">
        <a href="{{ route('public.blog') }}" class="text-sm font-semibold text-indigo-300">← All articles</a>
        <p class="mt-8 text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($post['published_at'])->toFormattedDateString() }}</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight sm:text-5xl">{{ $post['title'] }}</h1>
        <p class="mt-5 text-lg leading-8 text-slate-300">{{ $post['description'] }}</p>
        <div class="mt-10 space-y-8">
            @foreach ($post['sections'] as $section)
                <section>
                    <h2 class="text-xl font-semibold">{{ $section['title'] }}</h2>
                    <p class="mt-3 leading-8 text-slate-300">{{ $section['body'] }}</p>
                </section>
            @endforeach
        </div>
    </article>
</x-public-layout>
