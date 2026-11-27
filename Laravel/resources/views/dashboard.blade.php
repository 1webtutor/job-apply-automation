<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">JobPilot AI</h2>
                <p class="mt-1 text-sm text-gray-500">Your job search, organized. Applications are never submitted automatically.</p>
            </div>
            <a href="{{ route('workspace.page', ['page' => 'applications']) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">View applications</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <section aria-label="Application summary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                @foreach ([
                    ['Applications', $stats['applications'], 'text-indigo-700'],
                    ['Saved jobs', $stats['saved_jobs'], 'text-slate-700'],
                    ['Pending', $stats['pending_applications'], 'text-amber-700'],
                    ['Interviews', $stats['interviews'], 'text-sky-700'],
                    ['Offers', $stats['offers'], 'text-emerald-700'],
                    ['Rejected', $stats['rejected'], 'text-rose-700'],
                ] as [$label, $value, $color])
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                        <p class="mt-2 text-3xl font-semibold {{ $color }}">{{ $value }}</p>
                    </article>
                @endforeach
            </section>

            <section class="grid gap-6 lg:grid-cols-3">
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="font-semibold text-slate-900">Application activity</h3>
                            <p class="mt-1 text-sm text-slate-500">Applications submitted in the last 30 days</p>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-semibold text-slate-900">{{ $stats['success_rate'] }}%</p>
                            <p class="text-xs text-slate-500">offer conversion</p>
                        </div>
                    </div>
                    @php
                        $dailyMaximum = max(1, (int) collect($stats['applications_by_day'])->max('total'));
                    @endphp
                    <div class="mt-6 flex h-40 items-end gap-1" role="img" aria-label="Daily application counts">
                        @foreach ($stats['applications_by_day'] as $day)
                            @php $barHeight = max(3, (int) (($day['total'] / $dailyMaximum) * 100)); @endphp
                            <div class="group relative flex h-full flex-1 items-end" title="{{ $day['period'] }}: {{ $day['total'] }}">
                                <div class="w-full rounded-t bg-indigo-500 transition hover:bg-indigo-700" style="height: {{ $barHeight }}%"></div>
                                <span class="sr-only">{{ $day['period'] }}: {{ $day['total'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Daily activity · interview conversion {{ $stats['interview_conversion_rate'] }}%</p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-slate-900">By source</h3>
                    <p class="mt-1 text-sm text-slate-500">Application distribution</p>
                    <div class="mt-5 space-y-4">
                        @forelse ($stats['by_platform'] as $platform)
                            <div>
                                <div class="mb-1 flex justify-between text-sm">
                                    <span class="text-slate-600">{{ $platform['platform'] }}</span>
                                    <span class="font-medium text-slate-800">{{ $platform['total'] }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-slate-100">
                                    <div class="h-2 rounded-full bg-indigo-500" style="width: {{ min(100, (int) round($platform['total'] / max(1, $stats['applications']) * 100)) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="py-8 text-center text-sm text-slate-500">Add an application to see source analytics.</p>
                        @endforelse
                    </div>
                </article>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                @foreach ([
                    ['Applications per week', $stats['applications_by_week']],
                    ['Applications per month', $stats['applications_by_month']],
                ] as [$chartTitle, $series])
                    @php $seriesMaximum = max(1, (int) collect($series)->max('total')); @endphp
                    <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h3 class="font-semibold text-slate-900">{{ $chartTitle }}</h3>
                        <div class="mt-4 space-y-3">
                            @forelse ($series as $period)
                                <div class="grid grid-cols-[5rem_1fr_2rem] items-center gap-3 text-xs">
                                    <span class="text-slate-500">{{ $period['period'] }}</span>
                                    <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-indigo-500" style="width: {{ min(100, max(2, (int) round($period['total'] / $seriesMaximum * 100))) }}%"></div></div>
                                    <span class="text-right font-medium text-slate-700">{{ $period['total'] }}</span>
                                </div>
                            @empty
                                <p class="py-4 text-sm text-slate-500">Applications will be charted as you update your tracker.</p>
                            @endforelse
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <div>
                            <h3 class="font-semibold text-slate-900">Recent applications</h3>
                            <p class="mt-1 text-sm text-slate-500">Open the source listing to check for updates.</p>
                        </div>
                        <a href="{{ route('workspace.page', ['page' => 'applications']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">All applications</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($stats['latest_applications'] as $application)
                            <div class="flex items-center justify-between gap-4 px-6 py-4">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900">{{ $application->title }}</p>
                                    <p class="mt-1 truncate text-sm text-slate-500">{{ $application->company }} · {{ str_replace('_', ' ', ucfirst($application->status)) }}</p>
                                </div>
                                @if ($application->job_url)
                                    <a href="{{ $application->job_url }}" target="_blank" rel="noopener noreferrer" class="shrink-0 rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Open job</a>
                                @endif
                            </div>
                        @empty
                            <p class="px-6 py-8 text-center text-sm text-slate-500">Your tracked applications will appear here.</p>
                        @endforelse
                    </div>
                </article>

                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-6 py-4">
                        <h3 class="font-semibold text-slate-900">Recent activity</h3>
                        <p class="mt-1 text-sm text-slate-500">A timeline of changes in your workspace.</p>
                    </div>
                    <ol class="divide-y divide-slate-100">
                        @forelse ($stats['recent_activities'] as $activity)
                            <li class="flex gap-3 px-6 py-4">
                                <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-indigo-500"></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800">{{ $activity['description'] }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $activity['causer']['name'] ?? 'JobPilot AI' }} · {{ \Illuminate\Support\Carbon::parse($activity['created_at'])->diffForHumans() }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="px-6 py-8 text-center text-sm text-slate-500">Activity will appear here as you use JobPilot AI.</li>
                        @endforelse
                    </ol>
                </article>
            </section>

            @if ($stats['pending_answer_reviews'] > 0 || $stats['unread_notifications'] > 0)
                <aside class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950">
                    <strong>Needs your attention:</strong>
                    {{ $stats['pending_answer_reviews'] }} answer(s) awaiting review ·
                    {{ $stats['unread_notifications'] }} unread notification(s).
                    <a href="{{ route('workspace.page', ['page' => 'answer-library']) }}" class="ml-1 font-semibold underline">Review answer library</a>
                </aside>
            @endif

            <section class="rounded-xl border border-indigo-100 bg-indigo-50 p-5 text-sm text-indigo-950">
                <strong>Human review stays in control.</strong>
                JobPilot can help organize jobs and suggest answers, but it does not automate applications or submit answers.
            </section>
        </div>
    </div>
</x-app-layout>
