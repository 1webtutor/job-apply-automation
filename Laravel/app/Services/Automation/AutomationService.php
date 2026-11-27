<?php

namespace App\Services\Automation;

use App\Models\AiProviderConnection;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\CandidateProfile;
use App\Models\Document;
use App\Models\Job;
use App\Models\User;
use App\Services\AI\AiProviderManager;
use App\Services\Answers\AnswerLibraryService;
use App\Services\Applications\ApplicationService;
use App\Services\Jobs\JobMatchService;
use App\Services\Jobs\PortalRegistry;
use App\Services\Tenancy\TenantActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AutomationService
{
    public function __construct(
        private readonly PortalRegistry $portals,
        private readonly JobMatchService $matcher,
        private readonly AnswerLibraryService $answers,
        private readonly ApplicationService $applications,
        private readonly AiProviderManager $ai,
        private readonly TenantActivity $activity,
    ) {}

    public function rulesFor(User $user): AutomationRule
    {
        return AutomationRule::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'default_mode' => 'assisted',
                'min_match_score' => 70,
                'max_daily_applies' => 25,
                'allowed_portals' => AutomationRule::SUPPORTED_PORTALS,
                'pause_on_unknown_questions' => true,
                'pause_before_submit' => true,
                'auto_use_ai_answers' => false,
            ],
        );
    }

    public function queueRun(array $data, User $user): AutomationRun
    {
        $rules = $this->rulesFor($user);
        $job = isset($data['job_id']) ? Job::query()->findOrFail($data['job_id']) : null;
        $jobUrl = $data['job_url'] ?? $job?->url ?? '';
        if ($jobUrl === '') {
            throw ValidationException::withMessages(['job_url' => ['A job URL or job listing is required.']]);
        }

        $portal = strtolower($data['portal'] ?? $this->portals->identify($jobUrl));
        $mode = $data['mode'] ?? $rules->default_mode;

        if ($mode === 'auto') {
            $todayCount = AutomationRun::query()
                ->where('user_id', $user->id)
                ->where('status', 'submitted')
                ->whereDate('completed_at', today())
                ->count();

            if ($todayCount >= $rules->max_daily_applies) {
                throw ValidationException::withMessages([
                    'mode' => ["Daily auto-apply limit ({$rules->max_daily_applies}) reached."],
                ]);
            }

            $allowed = array_map('strtolower', $rules->allowed_portals ?? []);
            if ($allowed !== [] && ! in_array($portal, $allowed, true)) {
                throw ValidationException::withMessages([
                    'portal' => ["Portal '{$portal}' is not enabled for auto-apply in your rules."],
                ]);
            }
        }

        $resumeId = $data['resume_document_id']
            ?? Document::query()
                ->where('user_id', $user->id)
                ->where('kind', 'resume')
                ->orderByDesc('created_at')
                ->value('id');

        $matchScore = null;
        if ($job) {
            $profile = CandidateProfile::query()->where('user_id', $user->id)->first();
            $matchScore = $this->matcher->score($job, $profile)['score'] ?? null;
        }

        $run = AutomationRun::query()->create([
            'user_id' => $user->id,
            'job_id' => $job?->id,
            'resume_document_id' => $resumeId,
            'portal' => $portal,
            'job_url' => $jobUrl,
            'job_title' => $data['job_title'] ?? $job?->title,
            'company_name' => $data['company_name'] ?? $job?->company,
            'mode' => $mode,
            'status' => 'queued',
            'match_score' => $matchScore,
            'logs' => [['at' => now()->toIso8601String(), 'message' => "Queued in {$mode} mode for {$portal}."]],
        ]);

        $this->activity->record('automation', "Queued {$mode} apply run for {$portal}", $run);

        return $run;
    }

    public function claimNextPending(User $user): ?AutomationRun
    {
        return DB::transaction(function () use ($user): ?AutomationRun {
            $run = AutomationRun::query()
                ->where('user_id', $user->id)
                ->where('status', 'queued')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $run) {
                return null;
            }

            $logs = $run->logs ?? [];
            $logs[] = ['at' => now()->toIso8601String(), 'message' => 'Claimed by desktop companion worker.'];

            $run->update([
                'status' => 'claimed',
                'claimed_at' => now(),
                'logs' => $logs,
            ]);

            return $run->refresh();
        });
    }

    public function updateRun(AutomationRun $run, array $data, User $user): AutomationRun
    {
        $logs = $run->logs ?? [];
        if (! empty($data['log_message'])) {
            $logs[] = ['at' => now()->toIso8601String(), 'message' => $data['log_message']];
        }

        $status = $data['status'] ?? $run->status;
        $updates = [
            'status' => $status,
            'pause_reason' => $data['pause_reason'] ?? $run->pause_reason,
            'filled_fields' => $data['filled_fields'] ?? $run->filled_fields,
            'unresolved_questions' => $data['unresolved_questions'] ?? $run->unresolved_questions,
            'error_message' => $data['error_message'] ?? $run->error_message,
            'logs' => $logs,
        ];

        if ($status === 'running' && ! $run->started_at) {
            $updates['started_at'] = now();
        }
        if (in_array($status, ['paused', 'ready_to_submit'], true)) {
            $updates['paused_at'] = now();
        }
        if (in_array($status, ['submitted', 'failed', 'cancelled'], true)) {
            $updates['completed_at'] = now();
        }

        if ($status === 'submitted' && ! $run->application_id) {
            $application = $this->applications->create([
                'job_id' => $run->job_id,
                'resume_document_id' => $run->resume_document_id,
                'title' => $run->job_title ?: 'Automated Application',
                'company' => $run->company_name ?: ucfirst($run->portal),
                'job_url' => $run->job_url,
                'platform' => ucfirst($run->portal),
                'status' => 'applied',
                'notes' => "Submitted via {$run->mode} automation.",
            ], $user);
            $updates['application_id'] = $application->id;
        }

        $run->update($updates);

        if (in_array($status, ['paused', 'ready_to_submit', 'submitted', 'failed'], true)) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'automation.run.'.$status,
                'data' => [
                    'run_id' => $run->id,
                    'portal' => $run->portal,
                    'job_title' => $run->job_title,
                    'status' => $status,
                    'pause_reason' => $updates['pause_reason'],
                ],
            ]);
        }

        return $run->refresh();
    }

    /**
     * Resolve portal form questions using CandidateProfile, approved AnswerLibraryEntry, and optional AI.
     *
     * @param  list<array{id: string, label: string, type?: string, options?: list<string>}>  $questions
     * @return list<array{id: string, label: string, answer: ?string, source: string, confidence: float}>
     */
    public function resolveQuestions(array $questions, User $user, ?string $jobContext = null): array
    {
        $profile = CandidateProfile::query()->where('user_id', $user->id)->first();
        $rules = $this->rulesFor($user);
        $resolved = [];

        foreach ($questions as $q) {
            $label = $q['label'];
            $profileAnswer = $this->matchProfileField($label, $profile);
            if ($profileAnswer !== null) {
                $resolved[] = [
                    'id' => $q['id'],
                    'label' => $label,
                    'answer' => $profileAnswer,
                    'source' => 'profile',
                    'confidence' => 0.98,
                ];
                continue;
            }

            $libraryMatch = $this->answers->suggest($label);
            if ($libraryMatch) {
                $resolved[] = [
                    'id' => $q['id'],
                    'label' => $label,
                    'answer' => $libraryMatch->answer,
                    'source' => 'answer_library',
                    'confidence' => (float) ($libraryMatch->confidence ?? 0.85),
                ];
                continue;
            }

            $aiAnswer = null;
            if ($rules->auto_use_ai_answers) {
                $aiAnswer = $this->draftWithAi($label, $q['options'] ?? [], $profile, $jobContext, $rules->preferred_ai_provider);
            }

            $resolved[] = [
                'id' => $q['id'],
                'label' => $label,
                'answer' => $aiAnswer,
                'source' => $aiAnswer !== null ? 'ai_draft' : 'unresolved',
                'confidence' => $aiAnswer !== null ? 0.72 : 0.0,
            ];
        }

        return $resolved;
    }

    private function matchProfileField(string $label, ?CandidateProfile $profile): ?string
    {
        if (! $profile) {
            return null;
        }

        $lower = Str::lower($label);
        $map = [
            'full name' => $profile->full_name,
            'your name' => $profile->full_name,
            'first name' => Str::before($profile->full_name, ' '),
            'last name' => Str::contains($profile->full_name, ' ') ? Str::afterLast($profile->full_name, ' ') : '',
            'email' => $profile->email,
            'phone' => $profile->phone,
            'mobile' => $profile->phone,
            'city' => $profile->city,
            'state' => $profile->state,
            'country' => $profile->country,
            'location' => implode(', ', array_filter([$profile->city, $profile->state, $profile->country])),
            'current company' => $profile->current_company,
            'current title' => $profile->designation,
            'designation' => $profile->designation,
            'years of experience' => $profile->total_experience_years !== null ? (string) $profile->total_experience_years : null,
            'total experience' => $profile->total_experience_years !== null ? (string) $profile->total_experience_years : null,
            'current salary' => $profile->current_salary,
            'current ctc' => $profile->current_salary,
            'expected salary' => $profile->expected_salary,
            'expected ctc' => $profile->expected_salary,
            'notice period' => $profile->notice_period,
            'linkedin' => $profile->linkedin_url,
            'github' => $profile->github_url,
            'portfolio' => $profile->portfolio_url,
            'website' => $profile->portfolio_url,
        ];

        foreach ($map as $keyword => $value) {
            if ($value !== null && $value !== '' && Str::contains($lower, $keyword)) {
                return $value;
            }
        }

        return null;
    }

    /** @param list<string> $options */
    private function draftWithAi(
        string $question,
        array $options,
        ?CandidateProfile $profile,
        ?string $jobContext,
        ?string $preferredProvider,
    ): ?string {
        $providerKey = $preferredProvider ?: AiProviderConnection::query()
            ->where('is_enabled', true)
            ->value('provider');

        if (! $providerKey) {
            return null;
        }

        try {
            $skills = $profile ? implode(', ', array_slice($profile->technical_skills ?? [], 0, 15)) : '';
            $optionsText = $options !== [] ? 'Allowed options: '.implode(' | ', $options)."\n" : '';
            $prompt = "Answer this job application form question concisely and truthfully using the candidate profile.\n"
                ."Question: {$question}\n"
                .$optionsText
                .($profile ? "Candidate: {$profile->full_name}, {$profile->designation}, {$profile->total_experience_years} yrs exp, skills: {$skills}\n" : '')
                .($jobContext ? "Job Context: {$jobContext}\n" : '')
                .'Return only the direct answer text.';

            return trim($this->ai->complete($providerKey, $prompt)->text);
        } catch (\Throwable) {
            return null;
        }
    }
}
