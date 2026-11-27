<?php

namespace Tests\Feature;

use App\Models\ContactSubmission;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_marketing_and_policy_pages_render_with_metadata(): void
    {
        foreach (['/', '/features', '/pricing', '/faq', '/blog', '/contact', '/about', '/privacy', '/terms', '/cookies', '/refunds'] as $path) {
            $response = $this->get($path);

            $this->assertSame(200, $response->status(), 'Unexpected response for '.$path);
            $response
                ->assertSee('JobPilot AI')
                ->assertSee('og:title', false);
        }

        $this->get('/blog/a-practical-job-search-crm-workflow')
            ->assertOk()
            ->assertSee('A practical job-search CRM workflow');
    }

    public function test_contact_submission_is_validated_and_encrypted_at_rest(): void
    {
        $this->post('/contact', [
            'name' => 'Sam Candidate',
            'email' => 'sam@example.test',
            'message' => 'I would like to know more about the application tracker.',
            'privacy_consent' => '1',
            'website' => '',
        ])->assertRedirect();

        $submission = ContactSubmission::query()->sole();

        $this->assertSame('Sam Candidate', $submission->name);
        $this->assertSame('sam@example.test', $submission->email);
        $this->assertTrue($submission->privacy_consent);
        $this->assertStringNotContainsString('sam@example.test', $submission->getRawOriginal('email'));
        $this->assertStringNotContainsString('application tracker', $submission->getRawOriginal('message'));
    }

    public function test_contact_endpoint_is_rate_limited(): void
    {
        $payload = [
            'name' => 'Sam Candidate',
            'email' => 'sam@example.test',
            'message' => 'I would like to know more about the application tracker.',
            'privacy_consent' => '1',
            'website' => '',
        ];

        for ($submission = 0; $submission < 5; $submission++) {
            $this->post('/contact', $payload)->assertRedirect();
        }

        $this->post('/contact', $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('contact_submissions', 5);
    }

    public function test_pricing_distinguishes_free_and_sales_led_plans(): void
    {
        Plan::query()->create([
            'key' => 'free',
            'name' => 'Free',
            'monthly_price_cents' => 0,
            'annual_price_cents' => 0,
            'limits' => ['applications' => 25],
            'is_active' => true,
        ]);
        Plan::query()->create([
            'key' => 'enterprise',
            'name' => 'Enterprise',
            'monthly_price_cents' => 0,
            'annual_price_cents' => 0,
            'limits' => ['applications' => null],
            'is_active' => true,
        ]);

        $this->get('/pricing')
            ->assertOk()
            ->assertSee('$0')
            ->assertSee('Contact sales')
            ->assertSee('Free')
            ->assertSee('Enterprise');
    }

    public function test_contact_submission_requires_consent_and_valid_message(): void
    {
        $this->from('/contact')->post('/contact', [
            'name' => 'Sam Candidate',
            'email' => 'sam@example.test',
            'message' => 'Short',
        ])->assertSessionHasErrors(['message', 'privacy_consent']);

        $this->assertDatabaseCount('contact_submissions', 0);
    }
}
