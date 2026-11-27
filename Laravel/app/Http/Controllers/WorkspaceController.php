<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnswerRequest;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateCandidateProfileRequest;
use App\Models\AnswerLibraryEntry;
use App\Models\Application;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\CandidateProfile;
use App\Models\Document;
use App\Models\InterviewSession;
use App\Models\Job;
use App\Models\Organization;
use App\Models\Plan;
use App\Services\Answers\AnswerLibraryService;
use App\Services\Applications\ApplicationService;
use App\Services\Automation\AutomationService;
use App\Services\Automation\ExternalFormLoaderService;
use App\Services\Documents\DocumentService;
use App\Services\Jobs\PortalRegistry;
use App\Services\Profiles\CandidateProfileService;
use App\Services\Tenancy\TenantActivity;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkspaceController extends Controller
{
    public function index(string $page, Request $request): View
    {
        abort_unless(in_array($page, [
            'jobs', 'applications', 'automation', 'interview-helper', 'activities', 'resumes', 'answer-library',
            'candidate-profile', 'settings', 'logs',
        ], true), 404);

        $data = match ($page) {
            'jobs' => ['records' => Job::query()->latest('saved_at')->paginate(25)],
            'applications' => ['records' => Application::query()
                ->with(['resume:id,name', 'interviews:id,application_id,starts_at,type'])
                ->latest('updated_at')->paginate(25)],
            'automation' => [
                'rules' => app(AutomationService::class)->rulesFor($request->user()),
                'runs' => AutomationRun::query()
                    ->where('user_id', $request->user()->id)
                    ->with('application:id,title,company,status')
                    ->latest()
                    ->paginate(20),
                'appliedRuns' => AutomationRun::query()
                    ->where('user_id', $request->user()->id)
                    ->where('status', 'submitted')
                    ->with('application:id,title,company,status,applied_at,platform,job_url')
                    ->latest('completed_at')
                    ->limit(50)
                    ->get(),
                'portals' => AutomationRule::SUPPORTED_PORTALS,
            ],
            'interview-helper' => [
                'sessions' => InterviewSession::query()
                    ->where('user_id', $request->user()->id)
                    ->with('turns')
                    ->latest()
                    ->paginate(10),
            ],
            'activities', 'logs' => ['records' => $this->activities($request)],
            'resumes' => ['records' => Document::query()
                ->whereIn('kind', ['resume', 'cover_letter', 'certificate'])
                ->latest()->paginate(25)],
            'answer-library' => ['records' => AnswerLibraryEntry::query()->latest()->paginate(25)],
            'candidate-profile' => ['profile' => CandidateProfile::query()
                ->where('user_id', $request->user()->id)->firstOrFail()],
            'settings' => [
                'organization' => Organization::query()
                    ->with('plan')
                    ->findOrFail(app(TenantContext::class)->id()),
                'plans' => Plan::query()->where('is_active', true)->orderBy('monthly_price_cents')->get(),
                'portals' => app(PortalRegistry::class)->availableAdapters(),
                'tokens' => $request->user()->tokens()
                    ->latest()
                    ->get(['id', 'name', 'last_used_at', 'expires_at', 'created_at']),
            ],
        };

        return view('workspace.index', ['page' => $page, ...$data]);
    }

    public function storeJob(
        StoreJobRequest $request,
        PortalRegistry $portals,
        TenantActivity $activity,
    ): RedirectResponse {
        $data = $request->validated();
        $data['platform'] = $data['platform'] ?? $portals->identify($data['url']);
        $data['created_by'] = $request->user()->id;
        $data['saved_at'] = $data['saved_at'] ?? now();
        $job = Job::query()->create($data);
        $activity->record('jobs', 'Job saved', $job);

        return back()->with('status', 'Job saved to your workspace.');
    }

    public function storeApplication(
        StoreApplicationRequest $request,
        ApplicationService $applications,
    ): RedirectResponse {
        $applications->create($request->validated(), $request->user());

        return back()->with('status', 'Application added to your tracker.');
    }

    public function updateStatus(
        Request $request,
        Application $application,
        ApplicationService $applications,
    ): RedirectResponse {
        abort_unless(
            $application->user_id === $request->user()->id
                || $request->user()->isOrganizationAdmin($application->organization_id),
            403,
        );
        $data = $request->validate([
            'status' => ['required', Rule::in(Application::STATUSES)],
            'status_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $applications->update($application, $data, $request->user());

        return back()->with('status', 'Application status updated.');
    }

    public function uploadDocument(StoreDocumentRequest $request, DocumentService $documents): RedirectResponse
    {
        $data = $request->validated();
        $documents->upload(
            $data['file'],
            $request->user(),
            $data['kind'],
            $data['parent_version_id'] ?? null,
            $data['category'] ?? null,
            $data['tags'] ?? [],
        );

        return back()->with('status', 'Document uploaded securely.');
    }

    public function storeAnswer(
        StoreAnswerRequest $request,
        AnswerLibraryService $answers,
        TenantActivity $activity,
    ): RedirectResponse {
        $data = $request->validated();
        $entry = AnswerLibraryEntry::query()->create([
            ...$data,
            'user_id' => $request->user()->id,
            'normalized_question' => $answers->normalize($data['question']),
            'approval_status' => 'pending',
        ]);
        $activity->record('answer-library', 'Answer submitted for approval', $entry);

        return back()->with('status', 'Answer saved and marked for review.');
    }

    public function reviewAnswer(Request $request, AnswerLibraryEntry $answer, TenantActivity $activity): RedirectResponse
    {
        abort_unless($request->user()->isOrganizationAdmin($answer->organization_id), 403);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
        ]);
        $answer->update([
            'approval_status' => $data['decision'],
            'approved_by' => $data['decision'] === 'approved' ? $request->user()->id : null,
            'approved_at' => $data['decision'] === 'approved' ? now() : null,
        ]);
        $activity->record('answer-library', 'Answer '.$data['decision'], $answer);

        return back()->with('status', 'Answer review saved.');
    }

    public function updateProfile(
        UpdateCandidateProfileRequest $request,
        CandidateProfileService $profiles,
    ): RedirectResponse {
        $data = $request->validated();
        foreach ([
            'technical_skills', 'databases', 'frameworks',
            'cloud_technologies', 'devops_skills', 'soft_skills',
        ] as $field) {
            $data[$field] = collect($data[$field] ?? [])
                ->flatMap(fn (string $items) => explode(',', $items))
                ->map(fn (string $item) => trim($item))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }
        $profiles->save($request->user(), $data);

        return back()->with('status', 'Candidate profile updated.');
    }

    public function createApiToken(Request $request): Response
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $token = $request->user()->createToken($data['name'], ['*'], now()->addDays(30));

        return response()
            ->view('workspace.token-created', ['plainToken' => $token->plainTextToken])
            ->header('Cache-Control', 'no-store, private');
    }

    public function revokeApiToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return back()->with('status', 'API token revoked.');
    }

    public function updateAutomationRules(Request $request, AutomationService $automation): RedirectResponse
    {
        $data = $request->validate([
            'default_mode' => ['required', Rule::in(AutomationRun::MODES)],
            'min_match_score' => ['required', 'integer', 'between:0,100'],
            'max_daily_applies' => ['required', 'integer', 'between:1,200'],
            'allowed_portals' => ['nullable', 'array'],
            'allowed_portals.*' => ['string', Rule::in(AutomationRule::SUPPORTED_PORTALS)],
        ]);

        $rules = $automation->rulesFor($request->user());
        $rules->update([
            ...$data,
            'allowed_portals' => $data['allowed_portals'] ?? [],
            'pause_on_unknown_questions' => $request->boolean('pause_on_unknown_questions'),
            'pause_before_submit' => $request->boolean('pause_before_submit'),
            'auto_use_ai_answers' => $request->boolean('auto_use_ai_answers'),
        ]);

        return back()->with('status', 'Automation rules updated.');
    }

    public function queueAutomationRun(Request $request, AutomationService $automation): RedirectResponse
    {
        $data = $request->validate([
            'job_url' => ['required', 'url', 'max:2048'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'mode' => ['required', Rule::in(AutomationRun::MODES)],
        ]);

        $automation->queueRun($data, $request->user());

        return back()->with('status', 'Job queued for companion automation.');
    }

    public function approveAutomationRun(Request $request, AutomationRun $run, AutomationService $automation): RedirectResponse
    {
        abort_unless($run->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless($run->user_id === $request->user()->id, 403);

        $automation->updateRun($run, [
            'status' => 'submitted',
            'log_message' => 'Approved from web workspace.',
        ], $request->user());

        return back()->with('status', 'Automation run marked as submitted.');
    }

    public function loadExternalAutomationForm(Request $request, ExternalFormLoaderService $loader): RedirectResponse
    {
        $data = $request->validate([
            'job_url' => ['required', 'url', 'max:2048'],
        ]);

        $loaded = $loader->loadAndAutoFill($data['job_url'], $request->user());

        return redirect()
            ->route('workspace.page', ['page' => 'automation'])
            ->with('loadedForm', $loaded)
            ->with('status', 'Loaded external form ('.strtoupper($loaded['portal']).') and auto-filled '.collect($loaded['fields'])->whereNotNull('answer')->count().' fields.');
    }

    public function bulkQueueAutomation(Request $request, ExternalFormLoaderService $loader): RedirectResponse
    {
        $data = $request->validate([
            'job_urls_text' => ['required', 'string', 'max:20000'],
            'mode' => ['required', Rule::in(AutomationRun::MODES)],
        ]);

        $urls = preg_split('/\r\n|\r|\n/', $data['job_urls_text']) ?: [];
        $runs = $loader->queueBulk($urls, $data['mode'], $request->user(), true);

        return back()->with('status', 'Queued and auto-filled '.count($runs).' job site(s) across '.collect($runs)->pluck('portal')->unique()->implode(', ').'.');
    }

    public function showApplication(Application $application): View
    {
        abort_unless($application->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless(
            $application->user_id === auth()->id()
                || auth()->user()->isOrganizationAdmin($application->organization_id),
            403,
        );

        $application->load(['resume', 'coverLetter', 'statusHistory', 'interviews']);
        $automationRun = AutomationRun::query()
            ->where('application_id', $application->id)
            ->latest('id')
            ->first();

        return view('workspace.application-show', [
            'application' => $application,
            'automationRun' => $automationRun,
        ]);
    }

    public function download(Document $document, DocumentService $documents): StreamedResponse
    {
        abort_unless(
            $document->user_id === auth()->id()
                || auth()->user()->isOrganizationAdmin($document->organization_id),
            403,
        );

        return $documents->stream($document);
    }

    private function activities(Request $request): mixed
    {
        $period = $request->query('period');
        $start = match ($period) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            null, '' => null,
            default => abort(422, 'Period must be today, week, or month.'),
        };

        return Activity::query()
            ->where('properties->organization_id', app(TenantContext::class)->id())
            ->when($start, fn ($query) => $query->where('created_at', '>=', $start))
            ->with('causer:id,name')
            ->latest()
            ->paginate(30);
    }
}
