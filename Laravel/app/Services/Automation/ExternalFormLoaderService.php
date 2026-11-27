<?php

namespace App\Services\Automation;

use App\Models\AutomationRun;
use App\Models\CandidateProfile;
use App\Models\Document;
use App\Models\User;
use App\Services\Jobs\PortalRegistry;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class ExternalFormLoaderService
{
    public function __construct(
        private readonly PortalRegistry $portals,
        private readonly AutomationService $automation,
    ) {}

    /**
     * Fetch an external job URL safely, detect its portal, extract title/company and form fields,
     * and auto-fill them using the candidate's profile, approved answer library, and AI.
     *
     * @return array{
     *     job_url: string,
     *     portal: string,
     *     job_title: ?string,
     *     company_name: ?string,
     *     fetch_status: string,
     *     fields: list<array{id: string, label: string, type: string, options: list<string>, answer: ?string, source: string, confidence: float}>,
     *     resume: ?array{id: int, name: string}
     * }
     */
    public function loadAndAutoFill(string $url, User $user): array
    {
        $this->assertSafeExternalUrl($url);

        $portal = strtolower($this->portals->identify($url));
        $profile = CandidateProfile::query()->where('user_id', $user->id)->first();
        $resume = Document::query()
            ->where('user_id', $user->id)
            ->where('kind', 'resume')
            ->orderByDesc('created_at')
            ->first();

        $jobTitle = null;
        $companyName = null;
        $extractedQuestions = [];
        $fetchStatus = 'loaded';

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) JobPilotAI/1.0',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->get($url);

            if ($response->successful()) {
                $html = $response->body();
                [$jobTitle, $companyName, $extractedQuestions] = $this->parseHtml($html, $url);
            } else {
                $fetchStatus = 'http_'.$response->status();
            }
        } catch (\Throwable) {
            $fetchStatus = 'unreachable_using_standard_template';
        }

        if ($extractedQuestions === []) {
            $extractedQuestions = $this->standardPortalFields($portal);
        }

        $jobContext = trim(($jobTitle ?? '').' '.($companyName ? "at {$companyName}" : ''));
        $resolved = $this->automation->resolveQuestions($extractedQuestions, $user, $jobContext !== '' ? $jobContext : null);

        $fields = [];
        foreach ($extractedQuestions as $idx => $q) {
            $res = $resolved[$idx] ?? ['answer' => null, 'source' => 'unresolved', 'confidence' => 0.0];
            $fields[] = [
                'id' => $q['id'],
                'label' => $q['label'],
                'type' => $q['type'] ?? 'text',
                'options' => $q['options'] ?? [],
                'answer' => $res['answer'],
                'source' => $res['source'],
                'confidence' => $res['confidence'],
            ];
        }

        return [
            'job_url' => $url,
            'portal' => $portal,
            'job_title' => $jobTitle,
            'company_name' => $companyName,
            'fetch_status' => $fetchStatus,
            'fields' => $fields,
            'resume' => $resume ? ['id' => $resume->id, 'name' => $resume->name] : null,
        ];
    }

    /**
     * Queue multiple job URLs across different portals at once.
     *
     * @param  list<string>  $urls
     * @return list<AutomationRun>
     */
    public function queueBulk(array $urls, string $mode, User $user, bool $autoFillImmediately = true): array
    {
        $runs = [];
        foreach (array_values(array_unique(array_filter(array_map('trim', $urls)))) as $url) {
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $loaded = $autoFillImmediately ? $this->loadAndAutoFill($url, $user) : null;
            $filledMap = [];
            $unresolved = [];

            if ($loaded) {
                foreach ($loaded['fields'] as $field) {
                    if ($field['answer'] !== null && $field['answer'] !== '') {
                        $filledMap[$field['label']] = $field['answer'];
                    } else {
                        $unresolved[] = $field;
                    }
                }
            }

            $run = $this->automation->queueRun([
                'job_url' => $url,
                'portal' => $loaded['portal'] ?? null,
                'job_title' => $loaded['job_title'] ?? null,
                'company_name' => $loaded['company_name'] ?? null,
                'resume_document_id' => $loaded['resume']['id'] ?? null,
                'mode' => $mode,
            ], $user);

            if ($loaded) {
                $status = $mode === 'auto' && $unresolved === [] ? 'ready_to_submit' : 'paused';
                $run = $this->automation->updateRun($run, [
                    'status' => $status,
                    'pause_reason' => $unresolved !== [] ? 'missing_fields' : 'review_before_submit',
                    'filled_fields' => $filledMap,
                    'unresolved_questions' => $unresolved,
                    'log_message' => "Auto-filled ".count($filledMap)." fields from {$run->portal}.",
                ], $user);
            }

            $runs[] = $run;
        }

        return $runs;
    }

    private function assertSafeExternalUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            abort(422, 'Only valid http/https job URLs are supported.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            abort(422, 'Localhost URLs cannot be fetched as external job sites.');
        }

        $ip = gethostbyname($host);
        if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            abort(422, 'Private or reserved network addresses are not allowed.');
        }
    }

    /** @return array{0: ?string, 1: ?string, 2: list<array{id: string, label: string, type: string, options: list<string>}>} */
    private function parseHtml(string $html, string $url): array
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        $titleNode = $xpath->query('//h1')->item(0) ?: $xpath->query('//title')->item(0);
        $jobTitle = $titleNode ? Str::limit(trim(preg_replace('/\s+/', ' ', $titleNode->textContent)), 160, '') : null;

        $metaSite = $xpath->query('//meta[@property="og:site_name"]/@content')->item(0);
        $companyName = $metaSite ? trim($metaSite->nodeValue) : null;
        if (! $companyName) {
            $host = parse_url($url, PHP_URL_HOST) ?: '';
            $companyName = Str::title(Str::before(preg_replace('/^(www\.|boards\.|jobs\.)/i', '', $host), '.'));
        }

        $questions = [];
        $inputs = $xpath->query('//form//input | //form//textarea | //form//select');
        if ($inputs) {
            foreach ($inputs as $idx => $node) {
                if (! $node instanceof \DOMElement) {
                    continue;
                }
                $type = strtolower($node->getAttribute('type') ?: ($node->tagName === 'select' ? 'select' : 'text'));
                if (in_array($type, ['hidden', 'submit', 'button', 'image', 'reset', 'file'], true)) {
                    continue;
                }

                $id = $node->getAttribute('id') ?: ($node->getAttribute('name') ?: "ext_field_{$idx}");
                $label = $node->getAttribute('aria-label')
                    ?: $node->getAttribute('placeholder')
                    ?: $node->getAttribute('name')
                    ?: "Field {$idx}";

                if ($node->getAttribute('id') !== '') {
                    $labelNode = $xpath->query('//label[@for="'.addslashes($node->getAttribute('id')).'"]')->item(0);
                    if ($labelNode) {
                        $label = trim(preg_replace('/\s+/', ' ', $labelNode->textContent));
                    }
                }

                $options = [];
                if ($node->tagName === 'select') {
                    foreach ($node->getElementsByTagName('option') as $opt) {
                        $text = trim($opt->textContent);
                        if ($text !== '') {
                            $options[] = $text;
                        }
                    }
                }

                $questions[] = [
                    'id' => $id,
                    'label' => Str::limit(trim($label), 250, ''),
                    'type' => $type,
                    'options' => $options,
                ];

                if (count($questions) >= 35) {
                    break;
                }
            }
        }

        return [$jobTitle ?: null, $companyName ?: null, $questions];
    }

    /** @return list<array{id: string, label: string, type: string, options: list<string>}> */
    private function standardPortalFields(string $portal): array
    {
        return [
            ['id' => 'full_name', 'label' => 'Full Name', 'type' => 'text', 'options' => []],
            ['id' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => []],
            ['id' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => []],
            ['id' => 'location', 'label' => 'Location', 'type' => 'text', 'options' => []],
            ['id' => 'linkedin_url', 'label' => 'LinkedIn Profile URL', 'type' => 'url', 'options' => []],
            ['id' => 'github_url', 'label' => 'GitHub URL', 'type' => 'url', 'options' => []],
            ['id' => 'portfolio_url', 'label' => 'Portfolio / Website', 'type' => 'url', 'options' => []],
            ['id' => 'experience', 'label' => 'Years of Experience', 'type' => 'text', 'options' => []],
            ['id' => 'current_company', 'label' => 'Current Company', 'type' => 'text', 'options' => []],
            ['id' => 'expected_salary', 'label' => 'Expected Salary', 'type' => 'text', 'options' => []],
            ['id' => 'notice_period', 'label' => 'Notice Period', 'type' => 'text', 'options' => []],
        ];
    }
}
