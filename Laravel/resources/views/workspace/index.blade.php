<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">{{ match ($page) {
                'answer-library' => 'Answer Library',
                'candidate-profile' => 'Candidate Profile',
                'logs' => 'Activity Log',
                default => ucfirst($page),
            } }}</h2>
            <p class="mt-1 text-sm text-slate-500">Manage your job search information in your private workspace.</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($page === 'jobs')
            <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Saved jobs</h3></div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($records as $job)
                            <article class="flex flex-wrap items-start justify-between gap-4 p-5">
                                <div class="min-w-0">
                                    <h4 class="font-semibold text-slate-900">{{ $job->title }}</h4>
                                    <p class="mt-1 text-sm text-slate-600">{{ $job->company }} · {{ $job->location ?: 'Location not set' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $job->platform }} · Saved {{ $job->saved_at?->diffForHumans() }}</p>
                                </div>
                                <a href="{{ $job->url }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-slate-200 px-3 py-2 text-sm text-indigo-700 hover:bg-indigo-50">Open job</a>
                            </article>
                        @empty
                            <p class="p-8 text-center text-sm text-slate-500">Save a job link to start organizing your search.</p>
                        @endforelse
                    </div>
                    <div class="border-t border-slate-100 px-5 py-3">{{ $records->links() }}</div>
                </div>
                <form method="POST" action="{{ route('workspace.jobs.store') }}" class="h-fit space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-slate-900">Save a job</h3>
                    <label class="block text-sm text-slate-700">Title<input required name="title" maxlength="255" class="mt-1 w-full rounded-md border-slate-300" value="{{ old('title') }}"></label>
                    <label class="block text-sm text-slate-700">Company<input required name="company" maxlength="255" class="mt-1 w-full rounded-md border-slate-300" value="{{ old('company') }}"></label>
                    <label class="block text-sm text-slate-700">Job URL<input required type="url" name="url" maxlength="2048" placeholder="https://" class="mt-1 w-full rounded-md border-slate-300" value="{{ old('url') }}"></label>
                    <label class="block text-sm text-slate-700">Location<input name="location" maxlength="255" class="mt-1 w-full rounded-md border-slate-300" value="{{ old('location') }}"></label>
                    <label class="block text-sm text-slate-700">Job description<textarea name="description" rows="4" class="mt-1 w-full rounded-md border-slate-300">{{ old('description') }}</textarea></label>
                    <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save job</button>
                </form>
            </section>
        @elseif ($page === 'applications')
            <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Application pipeline</h3></div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($records as $application)
                            <article class="space-y-3 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <h4 class="font-semibold text-slate-900">{{ $application->title }}</h4>
                                        <p class="mt-1 text-sm text-slate-600">{{ $application->company }} · {{ $application->location ?: 'Location not set' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $application->platform ?: 'Company site' }} · {{ $application->applied_at?->format('M j, Y') ?: 'Not applied yet' }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span>
                                        @if ($application->job_url)
                                            <a href="{{ $application->job_url }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-slate-200 px-3 py-2 text-sm text-indigo-700 hover:bg-indigo-50">Check job</a>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
                                    <div class="flex items-center gap-3">
                                        <span>Resume: {{ $application->resume?->name ?? 'Not selected' }}</span>
                                        <a href="{{ route('workspace.applications.show', $application) }}" class="font-medium text-indigo-600 hover:underline">View Details →</a>
                                    </div>
                                    <form method="POST" action="{{ route('workspace.applications.status', $application) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf @method('PATCH')
                                        <label class="sr-only" for="status-{{ $application->id }}">Application status</label>
                                        <select id="status-{{ $application->id }}" name="status" class="rounded-md border-slate-300 py-1.5 text-sm">
                                            @foreach (\App\Models\Application::STATUSES as $status)
                                                <option value="{{ $status }}" @selected($application->status === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                                            @endforeach
                                        </select>
                                        <button class="rounded-md bg-slate-800 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Update</button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <p class="p-8 text-center text-sm text-slate-500">Track the roles you apply to here.</p>
                        @endforelse
                    </div>
                    <div class="border-t border-slate-100 px-5 py-3">{{ $records->links() }}</div>
                </div>
                <form method="POST" action="{{ route('workspace.applications.store') }}" class="h-fit space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-slate-900">Track an application</h3>
                    <label class="block text-sm text-slate-700">Job title<input required name="title" maxlength="255" class="mt-1 w-full rounded-md border-slate-300"></label>
                    <label class="block text-sm text-slate-700">Company<input required name="company" maxlength="255" class="mt-1 w-full rounded-md border-slate-300"></label>
                    <label class="block text-sm text-slate-700">Job URL<input required type="url" name="job_url" placeholder="https://" class="mt-1 w-full rounded-md border-slate-300"></label>
                    <label class="block text-sm text-slate-700">Status<select name="status" class="mt-1 w-full rounded-md border-slate-300">@foreach (\App\Models\Application::STATUSES as $status)<option value="{{ $status }}">{{ str_replace('_', ' ', ucfirst($status)) }}</option>@endforeach</select></label>
                    <label class="block text-sm text-slate-700">Notes<textarea name="notes" rows="3" class="mt-1 w-full rounded-md border-slate-300"></textarea></label>
                    <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Add to tracker</button>
                    <p class="text-xs text-slate-500">Tracking only. JobPilot AI will not submit applications.</p>
                </form>
            </section>
        @elseif ($page === 'resumes')
            <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Document vault</h3></div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($records as $document)
                            <article class="flex flex-wrap items-center justify-between gap-3 p-5">
                                <div><h4 class="font-medium text-slate-900">{{ $document->name }}</h4><p class="mt-1 text-sm text-slate-500">{{ str_replace('_', ' ', ucfirst($document->kind)) }} · {{ $document->category ?: 'Uncategorized' }} · v{{ $document->version }} · {{ number_format($document->size_bytes / 1024, 0) }} KB</p></div>
                                <a href="{{ route('workspace.documents.download', $document) }}" class="rounded-md border border-slate-200 px-3 py-2 text-sm text-indigo-700 hover:bg-indigo-50">Download</a>
                            </article>
                        @empty
                            <p class="p-8 text-center text-sm text-slate-500">Upload your first PDF or DOCX resume.</p>
                        @endforelse
                    </div>
                    <div class="border-t border-slate-100 px-5 py-3">{{ $records->links() }}</div>
                </div>
                <form method="POST" enctype="multipart/form-data" action="{{ route('workspace.documents.store') }}" class="h-fit space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-slate-900">Upload a document</h3>
                    <label class="block text-sm text-slate-700">Document type<select name="kind" class="mt-1 w-full rounded-md border-slate-300"><option value="resume">Resume</option><option value="cover_letter">Cover letter</option><option value="certificate">Certificate</option></select></label>
                    <label class="block text-sm text-slate-700">Name<input name="category" maxlength="100" placeholder="Senior Backend Engineer" class="mt-1 w-full rounded-md border-slate-300"></label>
                    <label class="block text-sm text-slate-700">PDF or DOCX file<input required type="file" name="file" accept=".pdf,.docx" class="mt-1 block w-full text-sm"></label>
                    <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Upload privately</button>
                    <p class="text-xs text-slate-500">Files are private and accessible only to authorized workspace members.</p>
                </form>
            </section>
        @elseif ($page === 'answer-library')
            <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Saved answers</h3></div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($records as $answer)
                            <article class="space-y-3 p-5">
                                <div class="flex flex-wrap justify-between gap-3"><h4 class="font-medium text-slate-900">{{ $answer->question }}</h4><span class="rounded-full bg-amber-50 px-3 py-1 text-xs text-amber-800">{{ ucfirst($answer->approval_status) }}</span></div>
                                <p class="whitespace-pre-wrap text-sm text-slate-600">{{ $answer->answer }}</p>
                                <p class="text-xs text-slate-500">{{ $answer->category }} · confidence {{ (int) round((float) $answer->confidence * 100) }}% · used {{ $answer->usage_count }} times</p>
                                @if (auth()->user()->isOrganizationAdmin($answer->organization_id) && $answer->approval_status === 'pending')
                                    <form method="POST" action="{{ route('workspace.answers.review', $answer) }}" class="flex gap-2">@csrf @method('PATCH')<button name="decision" value="approved" class="rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">Approve</button><button name="decision" value="rejected" class="rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Reject</button></form>
                                @endif
                            </article>
                        @empty
                            <p class="p-8 text-center text-sm text-slate-500">Confirmed answers will be stored here for review and reuse as suggestions.</p>
                        @endforelse
                    </div>
                    <div class="border-t border-slate-100 px-5 py-3">{{ $records->links() }}</div>
                </div>
                <form method="POST" action="{{ route('workspace.answers.store') }}" class="h-fit space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-slate-900">Save an answer</h3>
                    <label class="block text-sm text-slate-700">Question<input required name="question" maxlength="4000" class="mt-1 w-full rounded-md border-slate-300"></label>
                    <label class="block text-sm text-slate-700">Answer<textarea required name="answer" rows="5" maxlength="20000" class="mt-1 w-full rounded-md border-slate-300"></textarea></label>
                    <label class="block text-sm text-slate-700">Category<input name="category" maxlength="100" class="mt-1 w-full rounded-md border-slate-300"></label>
                    <input type="hidden" name="confidence" value="1">
                    <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save for approval</button>
                    <p class="text-xs text-slate-500">Answers are suggestions only. They are never automatically submitted.</p>
                </form>
            </section>
        @elseif ($page === 'candidate-profile')
            <form method="POST" action="{{ route('workspace.profile.update') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf @method('PUT')
                <section><h3 class="font-semibold text-slate-900">Personal</h3><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach (['full_name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'country' => 'Country'] as $field => $label)
                        <label class="block text-sm text-slate-700">{{ $label }}<input name="{{ $field }}" value="{{ old($field, $profile->{$field}) }}" @if(in_array($field, ['full_name', 'email'])) required @endif class="mt-1 w-full rounded-md border-slate-300"></label>
                    @endforeach
                </div></section>
                <section><h3 class="font-semibold text-slate-900">Professional</h3><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach (['designation' => 'Designation', 'current_company' => 'Current company', 'total_experience_years' => 'Total experience (years)', 'relevant_experience_years' => 'Relevant experience (years)', 'current_salary' => 'Current salary', 'expected_salary' => 'Expected salary', 'notice_period' => 'Notice period', 'linkedin_url' => 'LinkedIn URL', 'github_url' => 'GitHub URL', 'portfolio_url' => 'Portfolio URL'] as $field => $label)
                        <label class="block text-sm text-slate-700">{{ $label }}<input name="{{ $field }}" value="{{ old($field, $profile->{$field}) }}" class="mt-1 w-full rounded-md border-slate-300"></label>
                    @endforeach
                </div></section>
                <section><h3 class="font-semibold text-slate-900">Skills</h3><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach (['technical_skills' => 'Technical skills', 'databases' => 'Databases', 'frameworks' => 'Frameworks', 'cloud_technologies' => 'Cloud technologies', 'devops_skills' => 'DevOps', 'soft_skills' => 'Soft skills'] as $field => $label)
                        <div><p class="text-sm text-slate-700">{{ $label }}</p><input name="{{ $field }}[]" value="{{ old($field.'.0', implode(', ', $profile->{$field} ?? [])) }}" class="mt-1 w-full rounded-md border-slate-300" placeholder="Enter one or more items"></div>
                    @endforeach
                </div></section>
                <section class="grid gap-6 sm:grid-cols-2">
                    <div><h3 class="font-semibold text-slate-900">Education</h3><div class="mt-4 grid gap-3"><label class="block text-sm text-slate-700">Degree<input name="education[0][degree]" value="{{ old('education.0.degree', $profile->education[0]['degree'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300"></label><label class="block text-sm text-slate-700">Institution<input name="education[0][institution]" value="{{ old('education.0.institution', $profile->education[0]['institution'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300"></label><label class="block text-sm text-slate-700">Year<input name="education[0][year]" value="{{ old('education.0.year', $profile->education[0]['year'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300"></label></div></div>
                    <div><h3 class="font-semibold text-slate-900">Certification</h3><div class="mt-4 grid gap-3"><label class="block text-sm text-slate-700">Name<input name="certifications[0][name]" value="{{ old('certifications.0.name', $profile->certifications[0]['name'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300"></label><label class="block text-sm text-slate-700">Provider<input name="certifications[0][provider]" value="{{ old('certifications.0.provider', $profile->certifications[0]['provider'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300"></label><label class="block text-sm text-slate-700">Issue date<input type="date" name="certifications[0][issue_date]" value="{{ old('certifications.0.issue_date', $profile->certifications[0]['issue_date'] ?? '') }}" class="mt-1 w-full rounded-md border-slate-300"></label></div></div>
                </section>
                <button class="rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save profile</button>
            </form>
        @elseif ($page === 'automation')
            @php($loadedForm = session('loadedForm'))
            <section class="space-y-6">
                <div class="grid gap-6 lg:grid-cols-3">
                    <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h3 class="font-semibold text-slate-900">1. Multi-Site Auto-Apply Rules</h3>
                        <p class="mt-1 text-xs text-slate-500">Supports LinkedIn, Indeed, Naukri, Workday, Lever, Greenhouse, and external career sites.</p>
                        <form method="POST" action="{{ route('workspace.automation.rules') }}" class="mt-4 space-y-3">
                            @csrf
                            <label class="block text-sm text-slate-700">Default Mode
                                <select name="default_mode" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                    <option value="assisted" @selected($rules->default_mode === 'assisted')>Assisted Auto-Fill (Review before submit)</option>
                                    <option value="auto" @selected($rules->default_mode === 'auto')>Automated Apply Queue</option>
                                </select>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="block text-sm text-slate-700">Min Match %<input type="number" min="0" max="100" name="min_match_score" value="{{ $rules->min_match_score }}" class="mt-1 w-full rounded-md border-slate-300 text-sm"></label>
                                <label class="block text-sm text-slate-700">Max Daily<input type="number" min="1" max="200" name="max_daily_applies" value="{{ $rules->max_daily_applies }}" class="mt-1 w-full rounded-md border-slate-300 text-sm"></label>
                            </div>
                            <div class="space-y-1">
                                <span class="block text-sm text-slate-700">Enabled Job Sites</span>
                                <div class="grid grid-cols-2 gap-2 text-xs text-slate-700">
                                    @foreach ($portals as $portal)
                                        <label class="flex items-center gap-2"><input type="checkbox" name="allowed_portals[]" value="{{ $portal }}" @checked(in_array($portal, $rules->allowed_portals ?? [], true))> {{ ucfirst($portal) }}</label>
                                    @endforeach
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="pause_before_submit" value="1" @checked($rules->pause_before_submit)> Pause before final submit</label>
                            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="pause_on_unknown_questions" value="1" @checked($rules->pause_on_unknown_questions)> Pause on unknown questions</label>
                            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="auto_use_ai_answers" value="1" @checked($rules->auto_use_ai_answers)> Draft unknown answers with AI</label>
                            <button class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save Rules</button>
                        </form>
                    </article>

                    <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2 space-y-6">
                        <div>
                            <h3 class="font-semibold text-slate-900">2. Load External Job & Auto-Fill Form</h3>
                            <p class="mt-1 text-xs text-slate-500">Paste any external job URL to load its form fields and auto-fill them from your profile & Answer Library.</p>
                            <form method="POST" action="{{ route('workspace.automation.load_external') }}" class="mt-3 flex flex-wrap gap-2">
                                @csrf
                                <input required name="job_url" type="url" value="{{ $loadedForm['job_url'] ?? '' }}" placeholder="https://boards.greenhouse.io/... or https://jobs.lever.co/..." class="flex-1 rounded-md border-slate-300 text-sm">
                                <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Load External & Auto-Fill</button>
                            </form>

                            @if ($loadedForm)
                                <div class="mt-4 rounded-lg border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span class="inline-block rounded bg-indigo-600 px-2 py-0.5 text-xs font-semibold uppercase text-white">{{ $loadedForm['portal'] }}</span>
                                            <strong class="ml-2 text-sm text-slate-900">{{ $loadedForm['job_title'] ?: 'External Job Application' }}</strong>
                                            @if ($loadedForm['company_name'])
                                                <span class="text-xs text-slate-600">· {{ $loadedForm['company_name'] }}</span>
                                            @endif
                                        </div>
                                        <a href="{{ $loadedForm['job_url'] }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-indigo-700 hover:underline">Open External Site ↗</a>
                                    </div>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($loadedForm['fields'] as $field)
                                            <div class="rounded border border-slate-200 bg-white p-2.5 text-xs">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-medium text-slate-700">{{ $field['label'] }}</span>
                                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">{{ $field['source'] }}</span>
                                                </div>
                                                <input type="text" readonly value="{{ $field['answer'] ?? '' }}" placeholder="(Needs review)" class="mt-1 w-full rounded border-slate-200 bg-slate-50 px-2 py-1 text-xs text-slate-800">
                                            </div>
                                        @endforeach
                                    </div>
                                    <form method="POST" action="{{ route('workspace.automation.queue') }}" class="flex flex-wrap items-center gap-2 pt-1">
                                        @csrf
                                        <input type="hidden" name="job_url" value="{{ $loadedForm['job_url'] }}">
                                        <input type="hidden" name="job_title" value="{{ $loadedForm['job_title'] }}">
                                        <input type="hidden" name="company_name" value="{{ $loadedForm['company_name'] }}">
                                        <select name="mode" class="rounded-md border-slate-300 text-xs">
                                            <option value="auto">Automatic Apply</option>
                                            <option value="assisted">Assisted Fill</option>
                                        </select>
                                        <button class="rounded-md bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Queue Auto-Apply for This Site</button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        <div class="border-t border-slate-100 pt-5">
                            <h3 class="font-semibold text-slate-900">3. Bulk Multi-Site Auto-Apply</h3>
                            <p class="mt-1 text-xs text-slate-500">Paste multiple job URLs (one per line) across LinkedIn, Indeed, Naukri, Workday, Lever, or Greenhouse to auto-fill and queue them all at once.</p>
                            <form method="POST" action="{{ route('workspace.automation.bulk') }}" class="mt-3 space-y-3">
                                @csrf
                                <textarea name="job_urls_text" rows="3" required placeholder="https://www.linkedin.com/jobs/view/...&#10;https://boards.greenhouse.io/...&#10;https://jobs.lever.co/..." class="w-full rounded-md border-slate-300 text-sm"></textarea>
                                <div class="flex flex-wrap items-center gap-3">
                                    <select name="mode" class="rounded-md border-slate-300 text-sm">
                                        <option value="auto">Automatic Apply</option>
                                        <option value="assisted">Assisted Fill</option>
                                    </select>
                                    <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Auto-Fill & Queue All Sites</button>
                                </div>
                            </form>
                        </div>
                    </article>
                </div>

                <!-- AUTO-APPLIED SITES LIST WITH DIRECT DETAILS LINKS -->
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">Auto-Applied Sites & Direct Details Links</h3>
                            <p class="mt-1 text-xs text-slate-500">All completed applications with direct links to both the external job site and the internal application details page.</p>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $appliedRuns->count() }} Applied</span>
                    </div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                                <tr>
                                    <th class="px-3 py-2">Site</th>
                                    <th class="px-3 py-2">Role & Company</th>
                                    <th class="px-3 py-2">Mode</th>
                                    <th class="px-3 py-2">Applied At</th>
                                    <th class="px-3 py-2">Direct Links</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($appliedRuns as $applied)
                                    <tr>
                                        <td class="px-3 py-3"><span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold uppercase text-indigo-700">{{ $applied->portal }}</span></td>
                                        <td class="px-3 py-3">
                                            <p class="font-medium text-slate-900">{{ $applied->job_title ?: ($applied->application?->title ?? 'Application') }}</p>
                                            <p class="text-xs text-slate-500">{{ $applied->company_name ?: ($applied->application?->company ?? '—') }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-xs text-slate-600">{{ ucfirst($applied->mode) }}</td>
                                        <td class="px-3 py-3 text-xs text-slate-500">{{ $applied->completed_at?->format('M j, Y g:i A') ?? '—' }}</td>
                                        <td class="px-3 py-3">
                                            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                                                @if ($applied->application_id)
                                                    <a href="{{ route('workspace.applications.show', $applied->application_id) }}" class="text-indigo-600 hover:underline">Application Details →</a>
                                                @endif
                                                <a href="{{ $applied->job_url }}" target="_blank" rel="noopener noreferrer" class="text-slate-600 hover:underline">External Job ↗</a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-sm text-slate-500">No auto-applied sites yet. Queue a job above or approve a ready run below.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>

                <!-- QUEUE & RUNS -->
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Automation Queue & Recent Runs</h3>
                    <div class="mt-4 divide-y divide-slate-100">
                        @forelse ($runs as $run)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p class="text-sm font-medium text-slate-900">{{ $run->job_title ?: $run->job_url }} · <span class="uppercase text-xs text-indigo-700">{{ $run->portal }}</span></p>
                                    <p class="text-xs text-slate-500">{{ $run->company_name ?: 'Unknown company' }} · Mode: {{ $run->mode }} · Status: <strong>{{ $run->status }}</strong> @if ($run->pause_reason) ({{ $run->pause_reason }}) @endif</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($run->application_id)
                                        <a href="{{ route('workspace.applications.show', $run->application_id) }}" class="rounded-md border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Details →</a>
                                    @endif
                                    <a href="{{ $run->job_url }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Open Site ↗</a>
                                    @if (in_array($run->status, ['queued', 'paused', 'ready_to_submit'], true))
                                        <form method="POST" action="{{ route('workspace.automation.approve', $run->id) }}">@csrf<button class="rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Mark Applied</button></form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-sm text-slate-500">No automation runs queued yet.</p>
                        @endforelse
                    </div>
                </article>
            </section>
        @elseif ($page === 'interview-helper')
            <section class="space-y-6">
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Invisible Interview Helper (Rust Companion)</h3>
                    <p class="mt-1 text-sm text-slate-600">Launch the Rust Tauri Companion App on Windows and sign in with your Sanctum API token (Settings → API access tokens). The overlay uses <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">WDA_EXCLUDEFROMCAPTURE</code> so it stays hidden from Zoom, Meet, Teams, and screen shares.</p>
                </article>
                @forelse ($sessions as $session)
                    <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div><h4 class="font-semibold text-slate-900">{{ $session->title }}</h4><p class="text-xs text-slate-500">Mode: {{ $session->mode }} · Status: {{ $session->status }} · {{ $session->created_at->diffForHumans() }}</p></div>
                        </div>
                        <div class="mt-4 space-y-3">
                            @foreach ($session->turns as $turn)
                                <div class="rounded-lg border border-slate-100 bg-slate-50 p-4 text-sm">
                                    <p class="font-medium text-slate-800">Q ({{ $turn->source }}): {{ $turn->question }}</p>
                                    <p class="mt-2 text-slate-700">{{ $turn->answer }}</p>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <article class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">No interview helper sessions recorded yet.</article>
                @endforelse
            </section>
        @elseif ($page === 'settings')
            <section class="grid gap-6 lg:grid-cols-2">
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Workspace and plan</h3>
                    <p class="mt-3 text-sm text-slate-600">{{ $organization->name }} · {{ ucfirst($organization->plan?->name ?? 'Free') }}</p>
                    <p class="mt-2 text-sm text-slate-500">Billing credentials and Stripe checkout are not configured in this environment.</p>
                    <div class="mt-5 space-y-3">@foreach ($plans as $plan)<div class="flex justify-between border-t border-slate-100 pt-3 text-sm"><span>{{ $plan->name }}</span><span>${{ number_format($plan->monthly_price_cents / 100, 2) }}/month</span></div>@endforeach</div>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Portal adapter availability</h3>
                    <p class="mt-1 text-sm text-slate-500">Adapters are extension points only; no application submission is enabled.</p>
                    <ul class="mt-4 divide-y divide-slate-100">@foreach ($portals as $portal)<li class="flex justify-between py-3 text-sm"><span>{{ $portal['name'] }}</span><span class="text-slate-500">Disabled</span></li>@endforeach</ul>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div><h3 class="font-semibold text-slate-900">API access tokens</h3><p class="mt-1 text-sm text-slate-500">Tokens expire after 30 days. The secret is shown only once.</p></div>
                        <form method="POST" action="{{ route('workspace.tokens.store') }}" class="flex flex-wrap gap-2">@csrf<label class="sr-only" for="token-name">Token name</label><input id="token-name" required name="name" maxlength="100" placeholder="Integration name" class="rounded-md border-slate-300 text-sm"><button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Create token</button></form>
                    </div>
                    <div class="mt-5 divide-y divide-slate-100">@forelse ($tokens as $token)<div class="flex flex-wrap items-center justify-between gap-3 py-3"><div><p class="text-sm font-medium text-slate-800">{{ $token->name }}</p><p class="text-xs text-slate-500">Last used {{ $token->last_used_at?->diffForHumans() ?? 'never' }} · expires {{ $token->expires_at?->format('M j, Y') ?? 'never' }}</p></div><form method="POST" action="{{ route('workspace.tokens.destroy', $token->id) }}">@csrf @method('DELETE')<button class="rounded-md border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700">Revoke</button></form></div>@empty<p class="py-4 text-sm text-slate-500">No active API tokens.</p>@endforelse</div>
                </article>
            </section>
        @else
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-5"><h3 class="font-semibold text-slate-900">Workspace activity</h3><div class="mt-3 flex gap-2 text-sm"><a class="text-indigo-700" href="{{ route('workspace.page', ['page' => 'activities', 'period' => 'today']) }}">Today</a><a class="text-indigo-700" href="{{ route('workspace.page', ['page' => 'activities', 'period' => 'week']) }}">Week</a><a class="text-indigo-700" href="{{ route('workspace.page', ['page' => 'activities', 'period' => 'month']) }}">Month</a></div></div>
                <ol class="divide-y divide-slate-100">@forelse ($records as $activity)<li class="flex gap-3 p-5"><span class="mt-2 h-2 w-2 rounded-full bg-indigo-500"></span><div><p class="text-sm font-medium text-slate-800">{{ $activity->description }}</p><p class="mt-1 text-xs text-slate-500">{{ $activity->causer?->name ?? 'JobPilot AI' }} · {{ $activity->created_at->format('M j, Y g:i A') }}</p></div></li>@empty<li class="p-8 text-center text-sm text-slate-500">No activity in this period yet.</li>@endforelse</ol>
                <div class="border-t border-slate-100 px-5 py-3">{{ $records->links() }}</div>
            </section>
        @endif
    </main>
</x-app-layout>
