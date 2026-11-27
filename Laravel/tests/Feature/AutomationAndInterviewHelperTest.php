<?php

namespace Tests\Feature;

use App\Models\AnswerLibraryEntry;
use App\Models\CandidateProfile;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutomationAndInterviewHelperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    private function createVerifiedUser(): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $organization = Organization::query()->create([
            'name' => 'Workspace '.$user->id,
            'slug' => 'workspace-'.$user->id,
            'owner_id' => $user->id,
            'plan_id' => Plan::query()->where('key', 'free')->value('id'),
            'status' => 'active',
        ]);
        $organization->members()->attach($user->id, ['role' => 'owner', 'joined_at' => now()]);

        return $user;
    }

    public function test_user_can_configure_automation_rules_and_queue_assisted_or_auto_run(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user)
            ->putJson('/api/v1/automation/rules', [
                'default_mode' => 'auto',
                'min_match_score' => 80,
                'max_daily_applies' => 15,
                'allowed_portals' => ['linkedin', 'greenhouse', 'lever'],
                'pause_before_submit' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.default_mode', 'auto')
            ->assertJsonPath('data.min_match_score', 80);

        $queued = $this->actingAs($user)
            ->postJson('/api/v1/automation/runs', [
                'job_url' => 'https://boards.greenhouse.io/acme/jobs/12345',
                'job_title' => 'Senior Rust Engineer',
                'company_name' => 'Acme Corp',
                'mode' => 'assisted',
            ])
            ->assertCreated()
            ->assertJsonPath('data.portal', 'greenhouse')
            ->assertJsonPath('data.status', 'queued');

        $runId = $queued->json('data.id');

        $this->actingAs($user)
            ->getJson('/api/v1/automation/runs/pending')
            ->assertOk()
            ->assertJsonPath('data.id', $runId)
            ->assertJsonPath('data.status', 'claimed');

        $this->actingAs($user)
            ->patchJson("/api/v1/automation/runs/{$runId}", [
                'status' => 'ready_to_submit',
                'pause_reason' => 'review_before_submit',
                'filled_fields' => ['full_name' => 'Ada Lovelace'],
                'log_message' => 'Filled form fields, waiting for user submit.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'ready_to_submit');

        $this->actingAs($user)
            ->postJson("/api/v1/automation/runs/{$runId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $this->assertDatabaseHas('applications', [
            'user_id' => $user->id,
            'title' => 'Senior Rust Engineer',
            'company' => 'Acme Corp',
            'status' => 'applied',
        ]);
    }

    public function test_automation_resolves_questions_from_profile_and_approved_answer_library(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user)->getJson('/api/v1/dashboard')->assertOk();

        CandidateProfile::query()->create([
            'user_id' => $user->id,
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+1-555-0100',
            'linkedin_url' => 'https://linkedin.com/in/ada',
            'notice_period' => '2 weeks',
        ]);

        AnswerLibraryEntry::query()->create([
            'user_id' => $user->id,
            'question' => 'Are you authorized to work in the United States?',
            'normalized_question' => 'are you authorized to work in the united states',
            'answer' => 'Yes, I am authorized to work without sponsorship.',
            'approval_status' => 'approved',
            'confidence' => 0.95,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/automation/answers/resolve', [
                'questions' => [
                    ['id' => 'q1', 'label' => 'Full Name'],
                    ['id' => 'q2', 'label' => 'LinkedIn Profile URL'],
                    ['id' => 'q3', 'label' => 'Are you authorized to work in the United States?'],
                    ['id' => 'q4', 'label' => 'Describe your favorite distributed systems failure'],
                ],
            ])
            ->assertOk();

        $data = $response->json('data');
        $this->assertSame('Ada Lovelace', $data[0]['answer']);
        $this->assertSame('profile', $data[0]['source']);
        $this->assertSame('https://linkedin.com/in/ada', $data[1]['answer']);
        $this->assertSame('answer_library', $data[2]['source']);
        $this->assertSame('unresolved', $data[3]['source']);
    }

    public function test_interview_helper_session_and_turn_creation_works_with_local_fallback(): void
    {
        $user = $this->createVerifiedUser();

        $session = $this->actingAs($user)
            ->postJson('/api/v1/interview-helper/sessions', [
                'title' => 'Acme Staff Backend Round',
                'mode' => 'coding',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $sessionId = $session->json('data.id');

        $this->actingAs($user)
            ->postJson("/api/v1/interview-helper/sessions/{$sessionId}/ask", [
                'source' => 'screen',
                'mode' => 'coding',
                'question' => 'How would you implement an LRU Cache in O(1)?',
                'screen_context' => 'Design a data structure that follows Least Recently Used constraints.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.source', 'screen');

        $this->actingAs($user)
            ->postJson("/api/v1/interview-helper/sessions/{$sessionId}/end")
            ->assertOk()
            ->assertJsonPath('data.status', 'ended');
    }

    public function test_external_form_loader_bulk_multi_site_and_applied_sites_details_links(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user)->getJson('/api/v1/dashboard')->assertOk();

        CandidateProfile::query()->create([
            'user_id' => $user->id,
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+1-555-0199',
            'linkedin_url' => 'https://linkedin.com/in/ada',
        ]);

        Http::fake([
            'https://boards.greenhouse.io/*' => Http::response(
                '<html><head><title>Staff Engineer</title></head><body><h1>Staff Engineer</h1><form><label for="fn">Full Name</label><input id="fn" type="text"><label for="em">Email</label><input id="em" type="email"></form></body></html>',
                200
            ),
            '*' => Http::response('<html><title>Software Engineer</title></html>', 200),
        ]);

        $loaded = $this->actingAs($user)
            ->postJson('/api/v1/automation/load-external', [
                'job_url' => 'https://boards.greenhouse.io/acme/jobs/999',
            ])
            ->assertOk()
            ->assertJsonPath('data.portal', 'greenhouse')
            ->assertJsonPath('data.job_title', 'Staff Engineer');

        $this->assertSame('Ada Lovelace', $loaded->json('data.fields.0.answer'));
        $this->assertSame('ada@example.com', $loaded->json('data.fields.1.answer'));

        $bulk = $this->actingAs($user)
            ->postJson('/api/v1/automation/bulk', [
                'job_urls' => [
                    'https://boards.greenhouse.io/acme/jobs/999',
                    'https://jobs.lever.co/beta/1234',
                    'https://www.linkedin.com/jobs/view/555',
                ],
                'mode' => 'auto',
            ])
            ->assertCreated();

        $runId = $bulk->json('data.0.id');

        $this->actingAs($user)
            ->postJson("/api/v1/automation/runs/{$runId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $applied = $this->actingAs($user)
            ->getJson('/api/v1/automation/applied-sites')
            ->assertOk();

        $detailsUrl = $applied->json('data.0.details_url');
        $this->assertNotEmpty($detailsUrl);

        $this->actingAs($user)
            ->get($detailsUrl)
            ->assertOk()
            ->assertSee('Staff Engineer')
            ->assertSee('Auto-Filled Form Snapshot');
    }
}
