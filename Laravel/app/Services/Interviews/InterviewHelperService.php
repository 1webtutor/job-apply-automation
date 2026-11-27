<?php

namespace App\Services\Interviews;

use App\Models\AiProviderConnection;
use App\Models\AnswerLibraryEntry;
use App\Models\CandidateProfile;
use App\Models\InterviewSession;
use App\Models\InterviewTurn;
use App\Models\Job;
use App\Models\User;
use App\Services\AI\AiProviderManager;
use App\Services\Answers\AnswerLibraryService;
use App\Services\Tenancy\TenantActivity;
use Illuminate\Support\Str;

final class InterviewHelperService
{
    public function __construct(
        private readonly AiProviderManager $ai,
        private readonly AnswerLibraryService $answers,
        private readonly TenantActivity $activity,
    ) {}

    public function startSession(array $data, User $user): InterviewSession
    {
        $session = InterviewSession::query()->create([
            'user_id' => $user->id,
            'application_id' => $data['application_id'] ?? null,
            'job_id' => $data['job_id'] ?? null,
            'title' => $data['title'] ?? 'Live Interview Session',
            'mode' => $data['mode'] ?? 'behavioral',
            'status' => 'active',
            'ai_provider' => $data['ai_provider'] ?? null,
            'started_at' => now(),
        ]);

        $this->activity->record('interview-helper', 'Started live interview helper session', $session);

        return $session;
    }

    public function ask(InterviewSession $session, array $data, User $user): InterviewTurn
    {
        $started = microtime(true);
        $question = trim((string) ($data['question'] ?? ''));
        $screenContext = isset($data['screen_context']) ? trim((string) $data['screen_context']) : null;
        $mode = $data['mode'] ?? $session->mode;

        $profile = CandidateProfile::query()->where('user_id', $user->id)->first();
        $job = $session->job_id ? Job::query()->find($session->job_id) : null;
        $libraryMatch = $question !== '' ? $this->answers->suggest($question) : null;

        $providerKey = $session->ai_provider ?: AiProviderConnection::query()
            ->where('is_enabled', true)
            ->value('provider');

        $answerText = null;
        $bullets = [];
        $codeSnippet = null;

        if ($providerKey) {
            $prompt = $this->buildPrompt($question, $screenContext, $mode, $profile, $job, $libraryMatch);
            try {
                $raw = trim($this->ai->complete($providerKey, $prompt)->text);
                [$answerText, $bullets, $codeSnippet] = $this->parseStructuredResponse($raw);
            } catch (\Throwable) {
                $answerText = null;
            }
        }

        if ($answerText === null) {
            [$answerText, $bullets, $codeSnippet] = $this->localFallback($question, $screenContext, $mode, $profile, $libraryMatch);
        }

        $latencyMs = (int) round((microtime(true) - $started) * 1000);

        return InterviewTurn::query()->create([
            'interview_session_id' => $session->id,
            'source' => $data['source'] ?? 'audio',
            'question' => $question !== '' ? $question : '[Screen Capture Analysis]',
            'screen_context' => $screenContext,
            'answer' => $answerText,
            'bullet_points' => $bullets,
            'code_snippet' => $codeSnippet,
            'latency_ms' => $latencyMs,
        ]);
    }

    public function endSession(InterviewSession $session): InterviewSession
    {
        $session->update([
            'status' => 'ended',
            'ended_at' => now(),
        ]);

        return $session->refresh();
    }

    private function buildPrompt(
        string $question,
        ?string $screenContext,
        string $mode,
        ?CandidateProfile $profile,
        ?Job $job,
        ?AnswerLibraryEntry $libraryMatch,
    ): string {
        $skills = $profile ? implode(', ', array_slice($profile->technical_skills ?? [], 0, 15)) : 'N/A';
        $roleContext = match ($mode) {
            'coding' => 'Provide the optimal solution with time/space complexity and clean code.',
            'system_design' => 'Provide a structured architecture: requirements, API/data model, high-level components, scaling & bottlenecks.',
            'behavioral' => 'Use the STAR method (Situation, Task, Action, Result) grounded in the candidate profile.',
            default => 'Give a concise, confident, conversational interview answer.',
        };

        return "You are a real-time interview copilot. {$roleContext}\n"
            ."Format your output with:\n"
            ."SUMMARY: <2-4 sentence spoken answer>\n"
            ."BULLETS:\n- <key point 1>\n- <key point 2>\n- <key point 3>\n"
            ."CODE:\n```text\n<optional code or diagram if relevant, otherwise omit>\n```\n\n"
            .($profile ? "Candidate: {$profile->full_name}, {$profile->designation} at {$profile->current_company}, {$profile->total_experience_years} yrs, Skills: {$skills}\n" : '')
            .($job ? "Target Role: {$job->title} at {$job->company}\n" : '')
            .($libraryMatch ? "Approved Answer Reference: {$libraryMatch->answer}\n" : '')
            .($question !== '' ? "Interviewer Question: {$question}\n" : '')
            .($screenContext ? "Captured Screen / Problem Text:\n{$screenContext}\n" : '');
    }

    /** @return array{0: string, 1: list<string>, 2: ?string} */
    private function parseStructuredResponse(string $raw): array
    {
        $code = null;
        if (preg_match('/```[a-zA-Z0-9_-]*\R(.*?)```/s', $raw, $m)) {
            $code = trim($m[1]);
        }

        $bullets = [];
        if (preg_match_all('/^\s*[-*]\s+(.+)$/m', $raw, $bm)) {
            $bullets = array_values(array_slice(array_map('trim', $bm[1]), 0, 6));
        }

        $summary = $raw;
        if (preg_match('/SUMMARY:\s*(.+?)(?:\R(?:BULLETS|CODE):|\z)/s', $raw, $sm)) {
            $summary = trim($sm[1]);
        }

        return [$summary, $bullets, $code];
    }

    /** @return array{0: string, 1: list<string>, 2: ?string} */
    private function localFallback(
        string $question,
        ?string $screenContext,
        string $mode,
        ?CandidateProfile $profile,
        ?AnswerLibraryEntry $libraryMatch,
    ): array {
        if ($libraryMatch) {
            return [
                $libraryMatch->answer,
                [
                    'Matched from your approved Answer Library',
                    'Customize with a specific metric or recent project example',
                ],
                null,
            ];
        }

        $skills = $profile && ! empty($profile->technical_skills)
            ? implode(', ', array_slice($profile->technical_skills, 0, 5))
            : 'your core technical stack';

        $intro = $profile
            ? "Draw from your experience as {$profile->designation} ({$profile->total_experience_years} yrs) using {$skills}."
            : 'Configure an AI provider in Settings → AI Providers for live generative answers.';

        $bullets = match ($mode) {
            'coding' => [
                'Clarify input constraints, edge cases, and expected complexity first.',
                'State brute-force approach briefly, then optimize using hash map / two pointers / DP.',
                'Walk through a dry run and state Time & Space complexity.',
            ],
            'system_design' => [
                'Clarify functional & non-functional requirements (QPS, latency, consistency).',
                'Define core APIs, database schema, and caching/queueing layer.',
                'Discuss bottlenecks, sharding/replication, and observability.',
            ],
            default => [
                'Situation & Task: Set concise context and your specific responsibility.',
                "Action: Highlight technical decisions you made ({$skills}).",
                'Result: Quantify impact (latency, revenue, reliability, or delivery speed).',
            ],
        };

        $topic = Str::limit($question !== '' ? $question : ($screenContext ?? 'this prompt'), 120);

        return [
            "Prepared {$mode} talking points for: \"{$topic}\". {$intro}",
            $bullets,
            null,
        ];
    }
}
