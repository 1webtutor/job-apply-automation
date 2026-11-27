<?php

namespace App\Http\Controllers;

use App\Models\ContactSubmission;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    private const PAGES = [
        'features' => [
            'title' => 'Features',
            'description' => 'Track applications, manage resume versions, and keep interview preparation and reviewed answer suggestions together.',
            'eyebrow' => 'A practical job search workspace',
            'headline' => 'The details behind every next step.',
            'intro' => 'JobPilot AI organizes your job search without taking control away from you.',
            'sections' => [
                ['title' => 'A clear application pipeline', 'body' => 'Save a role, record the application, add a follow-up date, and keep status changes in one timeline. Open the original listing when you want to check for updates.'],
                ['title' => 'Candidate profile and documents', 'body' => 'Maintain your profile and privately store multiple resume versions, cover letters, and certificates.'],
                ['title' => 'Answers that stay yours', 'body' => 'Keep approved answers in a searchable library. Similar questions can surface suggestions, but you review and submit every response yourself.'],
                ['title' => 'Visible AI and automation boundaries', 'body' => 'Provider adapters are explicit and configurable. Portal adapters are tracking extension points; application submission automation is disabled.'],
            ],
        ],
        'pricing' => [
            'title' => 'Pricing',
            'description' => 'Review JobPilot AI plans and usage limits for organizing your job search.',
            'eyebrow' => 'Plans',
            'headline' => 'Choose the workspace that fits your search.',
            'intro' => 'Plan names, prices, and limits are configurable. Checkout is available only after payment credentials and product prices are configured.',
            'sections' => [
                ['title' => 'No surprise automation', 'body' => 'Plans support job tracking and candidate tools. No plan submits applications automatically.'],
                ['title' => 'Need a larger team?', 'body' => 'Enterprise plan limits and billing terms should be agreed directly before production checkout is enabled.'],
            ],
        ],
        'faq' => [
            'title' => 'Frequently asked questions',
            'description' => 'Answers about JobPilot AI, your data, AI suggestions, job tracking, and automation.',
            'eyebrow' => 'FAQ',
            'headline' => 'Good questions, clear answers.',
            'intro' => 'A few common questions about how JobPilot AI is designed to work.',
            'faqs' => [
                ['question' => 'Does JobPilot AI apply to jobs for me?', 'answer' => 'No. Portal adapters are tracking extension points only. Applications and answers are not submitted automatically.'],
                ['question' => 'Will AI invent answers from my profile?', 'answer' => 'The answer library can suggest previously approved content. You remain responsible for reviewing and submitting answers. Never use a suggestion that is inaccurate or out of date.'],
                ['question' => 'Can I track a job from an external careers site?', 'answer' => 'Yes. Save the job title, company, and original URL so you can return to the source listing.'],
                ['question' => 'Where are my resumes stored?', 'answer' => 'Documents use a private storage disk and are served through authenticated routes. Production storage and backup encryption must be configured by the service operator.'],
                ['question' => 'Are payment plans available?', 'answer' => 'The application has a Stripe foundation. Live checkout requires configured gateway credentials and price IDs.'],
            ],
        ],
        'blog' => [
            'title' => 'JobPilot AI blog',
            'description' => 'Practical ideas for organizing applications and keeping job-search answers accurate.',
            'eyebrow' => 'Ideas for your search',
            'headline' => 'Notes for a more intentional job search.',
            'intro' => 'Short, practical guidance for keeping your job search organized and your decisions your own.',
        ],
        'contact' => [
            'title' => 'Contact',
            'description' => 'Contact the JobPilot AI team with a product or support question.',
            'eyebrow' => 'Contact',
            'headline' => 'How can we help?',
            'intro' => 'Send a product or support question to the JobPilot AI team.',
        ],
        'about' => [
            'title' => 'About JobPilot AI',
            'description' => 'Why JobPilot AI focuses on careful, human-led job search organization.',
            'eyebrow' => 'About',
            'headline' => 'Helpful tools. Your judgment.',
            'intro' => 'Job searching involves many small details. JobPilot AI brings those details together so you can focus on the decisions that matter.',
            'sections' => [
                ['title' => 'Organized, not automated away', 'body' => 'The product is designed to help people keep track of applications, documents, follow-ups, and interview preparation.'],
                ['title' => 'Accuracy over assumptions', 'body' => 'Personal details and application answers should come from you. AI suggestions are visible and require human review.'],
                ['title' => 'Respect for access controls', 'body' => 'JobPilot AI does not bypass authentication, verification, CAPTCHA, OTP, or job-board access restrictions.'],
            ],
        ],
        'privacy' => [
            'title' => 'Privacy policy — draft',
            'description' => 'Draft privacy information for JobPilot AI. Operator and legal review is required before public launch.',
            'eyebrow' => 'Privacy · Draft',
            'headline' => 'Your information deserves careful handling.',
            'intro' => 'This draft describes data categories represented in the current application. It is not a final privacy notice and must be completed for the operator, jurisdictions, subprocessors, retention periods, and user rights before production use.',
            'sections' => [
                ['title' => 'Information the application can store', 'body' => 'Account details, candidate profile fields, resumes and other uploaded documents, job/application records, answer-library content, usage events, and security/activity records.'],
                ['title' => 'Use and service providers', 'body' => 'The application can send prompts to an AI provider only when a configured provider is explicitly used. Payment, email, cloud storage, and monitoring providers require operator configuration and their own data-processing review.'],
                ['title' => 'Retention and user requests', 'body' => 'Retention schedules, export, correction, and deletion procedures have not been finalized. These must be specified and tested before accepting customer data.'],
                ['title' => 'Operator contact', 'body' => 'The service operator must publish a monitored privacy contact and identify the legal entity responsible for this service before launch.'],
            ],
        ],
        'terms' => [
            'title' => 'Terms of service — draft',
            'description' => 'Draft terms for JobPilot AI. Legal review and operator-specific terms are required before launch.',
            'eyebrow' => 'Terms · Draft',
            'headline' => 'A clear agreement starts with clear expectations.',
            'intro' => 'This is a planning draft, not a binding agreement. Do not rely on it for commercial use until the operator, jurisdiction, service levels, payment terms, and dispute process are reviewed by counsel.',
            'sections' => [
                ['title' => 'Your account and information', 'body' => 'Users should provide accurate information, protect account credentials, and use only documents and content they are authorized to store.'],
                ['title' => 'AI suggestions and job tracking', 'body' => 'Suggestions can be incomplete or incorrect. Users are responsible for reviewing information and all communications or applications they choose to submit.'],
                ['title' => 'Availability and support', 'body' => 'Support hours, availability commitments, account suspension, termination, data export, and service changes need to be set by the service operator.'],
            ],
        ],
        'cookies' => [
            'title' => 'Cookie policy — draft',
            'description' => 'Draft information about cookies used by JobPilot AI. Confirm actual production cookies and analytics before launch.',
            'eyebrow' => 'Cookies · Draft',
            'headline' => 'Cookies should have a clear purpose.',
            'intro' => 'This draft must be reconciled with production configuration, browser testing, and applicable consent requirements.',
            'sections' => [
                ['title' => 'Session and security cookies', 'body' => 'Authenticated sessions and CSRF protection may require first-party cookies. Their lifetime and security attributes depend on deployment configuration.'],
                ['title' => 'Analytics and optional cookies', 'body' => 'No optional analytics or advertising cookies are part of the current application implementation. Re-audit if analytics, chat, or marketing tools are added.'],
                ['title' => 'Your choices', 'body' => 'A production cookie banner and consent controls must be added if optional cookies or local law require them.'],
            ],
        ],
        'refunds' => [
            'title' => 'Refund policy — draft',
            'description' => 'Draft refund information for JobPilot AI. Final terms must match the selected payment gateways and local law.',
            'eyebrow' => 'Refunds · Draft',
            'headline' => 'Billing terms must be clear before checkout.',
            'intro' => 'No final refund promise is made by this draft. Publish a reviewed policy before enabling live subscriptions.',
            'sections' => [
                ['title' => 'Subscription status', 'body' => 'The current billing foundation supports Stripe subscription records, but cancellation timing, renewal notices, refunds, and charge disputes require operator-defined terms and tested workflows.'],
                ['title' => 'How to request help', 'body' => 'Publish a real billing-support contact and response timeframe before enabling checkout.'],
                ['title' => 'Payment gateway rules', 'body' => 'Gateway-specific refund, tax, proration, and dispute behavior must be reconciled with this policy and applicable consumer-protection laws.'],
            ],
        ],
    ];

    private const POSTS = [
        'a-practical-job-search-crm-workflow' => [
            'title' => 'A practical job-search CRM workflow',
            'description' => 'A simple way to track saved roles, applications, follow-ups, and interviews without losing the source link.',
            'published_at' => '2026-11-19',
            'sections' => [
                ['title' => 'Capture the source', 'body' => 'Save the job URL with its title, company, location, and the date you found it. The original listing is the best place to check for changes.'],
                ['title' => 'Record the next action', 'body' => 'When you apply, record the date, resume version, and one concrete follow-up date. Keep the notes useful and avoid storing sensitive information you do not need.'],
                ['title' => 'Keep status changes meaningful', 'body' => 'Update the pipeline when the employer provides a real update. A small, consistent history is more useful than trying to automate an uncertain status.'],
            ],
        ],
        'keeping-application-answers-accurate' => [
            'title' => 'Keeping application answers accurate',
            'description' => 'How to use an answer library without turning suggestions into unreviewed claims.',
            'published_at' => '2026-11-19',
            'sections' => [
                ['title' => 'Store answers you can stand behind', 'body' => 'Keep answers specific to facts you have confirmed. Review salary, notice period, work authorization, and availability whenever circumstances change.'],
                ['title' => 'Treat similarity as a prompt to review', 'body' => 'Two questions can look similar and still ask for different information. Re-read the wording and context before adapting a prior answer.'],
                ['title' => 'Make the final decision visible', 'body' => 'AI can help organize information, but you should see and approve every answer before it is sent.'],
            ],
        ],
    ];

    public function show(string $page): View
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        return view('public.page', [
            'page' => $page,
            'content' => self::PAGES[$page],
            'plans' => $page === 'pricing'
                ? Plan::query()->where('is_active', true)->orderBy('id')->get()
                : collect(),
            'posts' => $page === 'blog' ? self::POSTS : [],
        ]);
    }

    public function post(string $slug): View
    {
        abort_unless(isset(self::POSTS[$slug]), 404);
        $post = self::POSTS[$slug];

        return view('public.post', ['slug' => $slug, 'post' => $post]);
    }

    public function contact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:320'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'privacy_consent' => ['accepted'],
            'website' => ['nullable', 'prohibited'],
        ]);

        ContactSubmission::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'message' => $data['message'],
            'privacy_consent' => true,
        ]);

        return back()->with('status', 'Thanks. Your message was received.');
    }
}
