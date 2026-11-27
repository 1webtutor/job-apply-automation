# JobPilot AI

JobPilot AI is a Laravel 12 application for managing job applications, candidate information, private documents, interview dates, and human-reviewed answer suggestions. It is designed as a multi-tenant SaaS foundation.

**Automation safety:** portal adapters are discovery/extension points only. There is no browser automation or application submission code. Answers remain suggestions and require human review. CAPTCHA, OTP, authentication, and access controls are never bypassed.

## Architecture

```mermaid
flowchart LR
    Browser[Blade + Livewire + Alpine] --> Web[Laravel web routes]
    Client[Sanctum API client] --> API[/api/v1]
    Web --> Domain[Application services]
    API --> Domain
    Domain --> Tenant[Organization tenant context]
    Domain --> DB[(PostgreSQL / SQLite)]
    Domain --> Files[Private local / S3 documents]
    Domain --> AI[AI provider adapters]
    Domain --> Queue[Redis + Horizon]
    Queue --> Scheduler[Laravel scheduler]
```

The application uses tenant-scoped Eloquent models, request validation, API resources, encrypted casts for candidate PII and provider credentials, audit activity records, private document storage, and a deterministic job-match scorer. Laravel's queue `jobs` table is retained; CRM job records use `job_listings`.

### Main code areas

- `app/Http/Controllers/Api/V1` — versioned REST endpoints and resources.
- `app/Services` — application lifecycle, document/profile storage, tenancy, matching, answer suggestions, AI adapters, usage limits, and dashboard queries.
- `app/Models` — tenant-scoped domain models and encrypted fields.
- `app/Http/Controllers/WorkspaceController.php` and `resources/views/workspace` — authenticated Blade screens and forms.
- `database/migrations` — Laravel package, SaaS, social account, and Stripe plan schema.
- `routes/api.php` and `routes/web.php` — REST API and browser routes.

## Requirements

- PHP 8.4 with `bcmath`, `curl`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_sqlite` or `pdo_pgsql`, and `zip`.
- Composer 2.
- Node.js 22 and npm.
- PostgreSQL 16 and Redis 7 for the Docker deployment. SQLite is supported for local development and tests.

## Local setup (Windows PowerShell)

From `E:\VSCode\AutoJobApply\Laravel`:

```powershell
Copy-Item .env.example .env
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

The two ignored PHP extensions are used by Horizon and are unavailable in the supplied Windows PHP build. Run Horizon in the Linux container for production; do not run it in Windows PHP. For local application development, the default SQLite, database queue, and database session configuration work without Redis.

For resume uploads in local PHP, set `upload_max_filesize=22M` and `post_max_size=24M` in the active `php.ini`, then restart PHP. Add your local host and port to `SANCTUM_STATEFUL_DOMAINS` when calling the API using browser-session authentication; personal API tokens work from command-line clients.

Register an account, verify its email, then manage roles, documents, applications, and profile details in the dashboard. Run `php artisan test` for unit and feature tests.

## REST API

All application endpoints use `/api/v1`, Sanctum authentication, verified email, organization membership, throttling, and organization scoping. Browser sessions are enabled for same-origin Sanctum requests. To create a personal token, use **Settings → API access tokens**. Tokens expire after 30 days and are shown only once. Send API tokens as `Authorization: Bearer <token>`. For a member of more than one organization, send the authorized organization ID in `X-Organization-ID`.

| Area | Routes |
|---|---|
| Dashboard | `GET /api/v1/dashboard` |
| Candidate profile | `GET`, `PUT /api/v1/profile` |
| Jobs | `GET`, `POST /api/v1/jobs`; `GET`, `DELETE /api/v1/jobs/{job}`; `GET /api/v1/jobs/{job}/match` |
| Applications | `GET`, `POST /api/v1/applications`; `GET`, `PUT`, `DELETE /api/v1/applications/{application}` |
| Documents | `GET`, `POST /api/v1/documents`; private download at `/api/v1/documents/{document}/download` |
| Answer library | `GET`, `POST /api/v1/answers`; `POST /api/v1/answers/suggest`; edit/review/delete routes |
| Cover letters | CRUD at `/api/v1/cover-letters` |
| Interviews and activity | `/api/v1/interviews`, `/api/v1/activities` |
| Notifications | `/api/v1/notifications` and read actions |
| AI providers | `GET /api/v1/ai-providers`, admin-only `PUT /api/v1/ai-providers/{provider}` |
| Billing | `/api/v1/billing/plans`, `/subscription`, `/checkout`, `/cancel` |
| Personal tokens | `/api/v1/tokens` |

`POST /api/stripe/webhook` is outside the versioned API and requires a configured Stripe webhook secret/signature. AI answers are not automatically saved or submitted. The answer endpoint returns confirmed library suggestions for a user to review.

## AI provider setup

AI adapters are available for Gemini, OpenRouter, Claude, OpenAI, and Ollama. An organization owner/admin can configure encrypted provider credentials using `PUT /api/v1/ai-providers/{provider}`; secret values are never returned by settings endpoints. Ollama's base URL is server-controlled using `OLLAMA_BASE_URL` to avoid user-controlled server-side requests. Provider calls are metered against the plan. No provider is called implicitly by job tracking or answer suggestions.

## Documents and storage

Uploads accept PDF/DOCX up to 20 MB and are stored on the private `private` disk by default. To use S3-compatible private storage, configure `AWS_*` values and set `PRIVATE_FILESYSTEM_DISK=s3-private`. Never make the document bucket public. Serve documents through the authenticated download route.

## Google login

Create OAuth credentials in Google Cloud, set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI`, and register the exact redirect URI with Google. The callback requires Google's `email_verified` claim. Existing accounts are linked only when their email is already verified.

## Stripe billing

Set `STRIPE_KEY`, `STRIPE_SECRET`, and `STRIPE_WEBHOOK_SECRET`. Create Stripe monthly and annual prices for paid plans, then set `plans.stripe_monthly_price_id` / `plans.stripe_annual_price_id` to their Stripe Price IDs. Free/starter/pro/enterprise limits are seeded by `php artisan db:seed`. A signed subscription webhook maps Stripe prices to the workspace plan. Checkout remains unavailable until actual Stripe prices and credentials are configured.

## Docker deployment

1. Copy `.env.example` to `.env`; set a unique `APP_KEY` using `php artisan key:generate`, a strong `DB_PASSWORD`, `APP_URL`, and required integration secrets.
2. Set `APP_URL` to the public HTTPS address. Configure Google and Stripe callback/webhook URLs if enabled.
3. Build and start services:

   ```powershell
   docker compose build
   docker compose up -d
   docker compose exec app php artisan migrate --seed --force
   ```

4. Put a TLS-terminating reverse proxy/load balancer in front of the Nginx service and configure trusted proxies, HTTPS, backups, and monitoring before public exposure.

Compose runs PHP-FPM, Nginx, PostgreSQL, Redis, Horizon, and the Laravel scheduler. Database, queue, and storage data use named volumes. Do not mount a development `.env` into a public production build or enable `APP_DEBUG`.

## Operations and known scope

- Use `php artisan migrate --force` for forward-only production migrations; back up PostgreSQL and private object storage before releases.
- `php artisan horizon` and `php artisan schedule:work` are separate container processes.
- Telescope is installed; restrict or disable its dashboard in production and configure retention.
- Activity logs contain workspace-scoped events; configure log retention and backups to meet applicable privacy obligations.
- Plans have seed limits and usage accounting. Production plan/price management, team invitations, complete permission matrices, email/browser notification delivery, revenue/admin dashboards, and legal pages still require product-specific configuration/implementation.
- Portal names are classified for tracking only. There is no Skyvern/Playwright job-application automation, job-board scraping, or automatic submission.
- Have counsel review terms, privacy, retention, and data-processing policies before collecting real candidate data.
