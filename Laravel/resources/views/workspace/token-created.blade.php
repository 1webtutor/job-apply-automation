<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-slate-900">API token created</h2></x-slot>
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-amber-200 bg-amber-50 p-6">
            <h3 class="font-semibold text-amber-950">Copy this token now</h3>
            <p class="mt-2 text-sm leading-6 text-amber-900">The full token will not be displayed again. Treat it like a password and do not share it.</p>
            <code class="mt-4 block overflow-x-auto break-all rounded-lg border border-amber-200 bg-white p-4 text-sm text-slate-900">{{ $plainToken }}</code>
            <a href="{{ route('workspace.page', ['page' => 'settings']) }}" class="mt-5 inline-flex rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Return to settings</a>
        </section>
    </main>
</x-app-layout>
