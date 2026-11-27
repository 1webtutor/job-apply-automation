<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">{{ $application->title }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $application->company }} · {{ $application->platform ?: 'External Site' }} · Status: <strong>{{ ucfirst(str_replace('_', ' ', $application->status)) }}</strong></p>
            </div>
            <div class="flex items-center gap-3">
                @if ($application->job_url)
                    <a href="{{ $application->job_url }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Open External Job Posting ↗</a>
                @endif
                <a href="{{ route('workspace.page', ['page' => 'automation']) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Back to Auto-Apply</a>
            </div>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <section class="grid gap-6 lg:grid-cols-3">
            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <h3 class="font-semibold text-slate-900">Application Details</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-slate-500">Company</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $application->company }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Job Site / Portal</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $application->platform ?: 'Direct' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Applied At</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $application->applied_at?->format('M j, Y g:i A') ?? 'Not submitted yet' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Resume Used</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            @if ($application->resume)
                                <a class="text-indigo-600 hover:underline" href="{{ route('workspace.documents.download', $application->resume->id) }}">{{ $application->resume->name }}</a>
                            @else
                                None attached
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">External Job URL</dt>
                        <dd class="mt-1 break-all">
                            @if ($application->job_url)
                                <a class="text-indigo-600 hover:underline" href="{{ $application->job_url }}" target="_blank" rel="noopener noreferrer">{{ $application->job_url }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @if ($application->notes)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">Notes</dt>
                            <dd class="mt-1 text-slate-700">{{ $application->notes }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($automationRun && ! empty($automationRun->filled_fields))
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h4 class="font-semibold text-slate-900">Auto-Filled Form Snapshot ({{ strtoupper($automationRun->portal) }})</h4>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($automationRun->filled_fields as $field => $val)
                                <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs">
                                    <span class="block font-medium text-slate-600">{{ $field }}</span>
                                    <span class="mt-1 block text-slate-900">{{ is_array($val) ? implode(', ', $val) : $val }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>

            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-slate-900">Update Pipeline Status</h3>
                <form method="POST" action="{{ route('workspace.applications.status', $application->id) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="w-full rounded-md border-slate-300 text-sm">
                        @foreach (\App\Models\Application::STATUSES as $status)
                            <option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save Status</button>
                </form>

                <h4 class="mt-6 font-semibold text-slate-900">Status History</h4>
                <ol class="mt-3 space-y-3 border-l border-slate-200 pl-4 text-xs">
                    @forelse ($application->statusHistory as $event)
                        <li>
                            <p class="font-medium text-slate-800">{{ ucfirst(str_replace('_', ' ', $event->to_status)) }}</p>
                            <p class="text-slate-500">{{ $event->note }} · {{ $event->created_at?->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="text-slate-500">No history events yet.</li>
                    @endforelse
                </ol>
            </article>
        </section>
    </main>
</x-app-layout>
