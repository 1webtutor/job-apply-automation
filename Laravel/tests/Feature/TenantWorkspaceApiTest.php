<?php

namespace Tests\Feature;

use App\Models\AiProviderConnection;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantWorkspaceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_user_can_create_and_list_applications_in_their_workspace(): void
    {
        $user = $this->createWorkspaceUser('member@example.test');
        $this->actingAs($user);

        $this->postJson('/api/v1/applications', [
            'title' => 'Backend Engineer',
            'company' => 'Example Corp',
            'job_url' => 'https://careers.example.test/jobs/123',
            'status' => 'applied',
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Backend Engineer')
            ->assertJsonPath('data.status', 'applied');

        $this->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonPath('data.0.company', 'Example Corp');
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('applications', 1)
            ->assertJsonPath('interviews', 0);

        $this->assertNotNull(Application::query()->firstOrFail()->applied_at);
    }

    public function test_application_from_another_organization_is_not_visible(): void
    {
        $owner = $this->createWorkspaceUser('owner@example.test');
        $this->actingAs($owner);
        $response = $this->postJson('/api/v1/applications', [
            'title' => 'Private role',
            'company' => 'Private company',
            'job_url' => 'https://example.test/private',
        ])->assertCreated();
        $applicationId = $response->json('data.id');
        $otherUser = $this->createWorkspaceUser('other@example.test');
        $this->actingAs($otherUser);

        $this->getJson('/api/v1/applications/'.$applicationId)->assertNotFound();
    }

    public function test_members_cannot_list_private_records_owned_by_other_members(): void
    {
        $owner = $this->createWorkspaceUser('workspace-owner@example.test');
        $this->actingAs($owner);
        $ownerApplicationId = $this->postJson('/api/v1/applications', [
            'title' => 'Owner role',
            'company' => 'Owner company',
            'job_url' => 'https://example.test/owner-role',
            'notes' => 'Confidential owner notes',
        ])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/interviews', [
            'application_id' => $ownerApplicationId,
            'starts_at' => now()->addDay()->toISOString(),
            'notes' => 'Confidential interview notes',
        ])->assertCreated();
        $this->postJson('/api/v1/cover-letters', [
            'name' => 'Owner letter',
            'content' => 'Confidential cover letter content.',
        ])->assertCreated();

        $organization = $owner->organizations()->firstOrFail();
        $member = User::factory()->create([
            'email' => 'workspace-member@example.test',
            'email_verified_at' => now(),
        ]);
        $organization->members()->attach($member->id, [
            'role' => 'member',
            'joined_at' => now(),
        ]);
        $this->actingAs($member);
        $memberApplicationId = $this->postJson('/api/v1/applications', [
            'title' => 'Member role',
            'company' => 'Member company',
            'job_url' => 'https://example.test/member-role',
        ])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/interviews', [
            'application_id' => $memberApplicationId,
            'starts_at' => now()->addDays(2)->toISOString(),
            'notes' => 'Member interview notes.',
        ])->assertCreated();
        $this->postJson('/api/v1/cover-letters', [
            'name' => 'Member letter',
            'content' => 'Member cover letter content.',
        ])->assertCreated();

        $this->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $memberApplicationId)
            ->assertDontSee('Confidential owner notes');
        $this->getJson('/api/v1/interviews')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertDontSee('Confidential interview notes');
        $this->getJson('/api/v1/cover-letters')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertDontSee('Confidential cover letter content.');

        $this->actingAs($owner)
            ->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_new_answers_are_not_suggested_before_approval(): void
    {
        $user = $this->createWorkspaceUser('answers@example.test');
        $this->actingAs($user);

        $this->postJson('/api/v1/answers', [
            'question' => 'Are you authorized to work in the country?',
            'answer' => 'Yes, I have valid work authorization.',
            'confidence' => 1,
        ])->assertCreated()
            ->assertJsonPath('data.approval_status', 'pending');

        $this->postJson('/api/v1/answers/suggest', [
            'question' => 'Are you authorized to work in the country?',
        ])->assertOk()->assertJsonPath('data', null);
    }

    public function test_dashboard_and_workspace_screens_render_for_a_verified_member(): void
    {
        $user = $this->createWorkspaceUser('screens@example.test');
        app(TenantContext::class)->set($user->organizations()->value('organizations.id'));
        CandidateProfile::query()->create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
        ]);
        $this->actingAs($user);

        $this->get('/dashboard')->assertOk()->assertSee('JobPilot AI');
        foreach ([
            '/jobs', '/applications', '/activities', '/resumes',
            '/answer-library', '/candidate-profile', '/settings', '/logs',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_provider_credentials_are_encrypted_and_never_returned(): void
    {
        $user = $this->createWorkspaceUser('provider@example.test');
        $this->actingAs($user);
        $secret = 'test-secret-credential-123';

        $this->putJson('/api/v1/ai-providers/openai', [
            'enabled' => true,
            'credential' => $secret,
            'model' => 'gpt-4o-mini',
        ])->assertOk()
            ->assertJsonPath('data.credential', 'stored')
            ->assertDontSee($secret);

        $this->getJson('/api/v1/ai-providers')
            ->assertOk()
            ->assertJsonPath('data.2.provider', 'claude')
            ->assertDontSee($secret);
        $this->assertNotSame(
            $secret,
            DB::table('ai_provider_connections')->value('credentials'),
        );
        $this->assertSame($secret, AiProviderConnection::query()->firstOrFail()->credentials);
    }

    public function test_personal_api_token_is_created_and_can_be_revoked(): void
    {
        $user = $this->createWorkspaceUser('token@example.test');
        $this->actingAs($user);

        $response = $this->postJson('/api/v1/tokens', ['name' => 'CI integration'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'CI integration');
        $tokenId = $response->json('data.id');
        $this->assertNotEmpty($response->json('data.token'));

        $this->deleteJson('/api/v1/tokens/'.$tokenId)->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_free_plan_application_limit_is_enforced(): void
    {
        $user = $this->createWorkspaceUser('limits@example.test');
        $this->actingAs($user);

        for ($number = 1; $number <= 25; $number++) {
            $this->postJson('/api/v1/applications', [
                'title' => 'Role '.$number,
                'company' => 'Company '.$number,
                'job_url' => 'https://example.test/jobs/'.$number,
            ])->assertCreated();
        }

        $this->postJson('/api/v1/applications', [
            'title' => 'Over limit role',
            'company' => 'Company 26',
            'job_url' => 'https://example.test/jobs/26',
        ])->assertTooManyRequests();
        $this->assertSame(25, Application::query()->count());
    }

    private function createWorkspaceUser(string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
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
}
