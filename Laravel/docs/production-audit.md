# JobPilot AI production audit

**Reviewed:** 2026-11-19  
**Scope:** Current Laravel 12 application in this directory; source, routes, migrations, tests, configuration, CI, Docker, and public pages. This is a repository audit, not a penetration test or a production load test.

**Progress update:** Access-control fixes and the public-site increment were implemented after this review. Their completion and validation are recorded below; the overall production decision remains unchanged because legal, payment, operations, and deployment gates are still open.

## Executive decision

**Not ready for commercial production.** The project has a useful Laravel foundation: authentication, tenant-scoped models, job/application tracking, profile and document workflows, an answer library, dashboard queries, provider interfaces, Stripe/Cashier scaffolding, API routes, and Docker/CI files. Several requested product areas remain absent, access policy is inconsistent on list endpoints, and deployment against the stated PostgreSQL/Redis runtime has not been demonstrated from this Windows environment.

### Readiness score

| Area | Score / 10 | Assessment |
|---|---:|---|
| Core Laravel architecture | 6 | Services, models, requests, resources, tenant context, and package scaffolding exist. Controllers still combine substantial workflow logic. |
| Product completeness | 3 | Basic tracking and profile screens work; major requested modules and public pages are missing. |
| Tenant authorization | 4 | Global tenant scopes are a good base, but list/detail visibility is inconsistent and role/permission workflows are not complete. |
| Security and privacy | 5 | CSRF, password hashing, encrypted casts, private downloads, and signed Stripe webhook support exist. Data-at-rest, audit coverage, and access controls need hardening. |
| Billing readiness | 2 | Stripe-only foundation; no Razorpay/Dodo drivers, complete subscription lifecycle, or tested live webhooks. |
| Data model and scale | 4 | Useful indexes and foreign keys exist, but profile/history data is incomplete and tenant integrity is not enforced by composite constraints. |
| Performance evidence | 3 | No measured page/dashboard latency, cache strategy, or load test. Dashboard has a multi-query summary and no query-budget regression tests. |
| Operations and hosting | 3 | Compose and CI scaffolding exist. Docker is unavailable here; PostgreSQL/Redis container deployment and backup/restore have not been verified. |
| Test maturity | 3 | Focused feature coverage exists. No coverage gate, provider/webhook integration suite, browser test, or tested restore/scale scenario. |

**Overall: 3/10 (foundation only).** The score is a readiness judgment, not a claim that a measured production SLO has been met.

## Audit findings

### Security review

The independent security review reported one confirmed medium-severity authorization inconsistency:

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟡 MEDIUM | `app/Http/Controllers/Api/V1/ApplicationController.php`, `app/Http/Controllers/Api/V1/InterviewController.php`, `app/Http/Controllers/Api/V1/CoverLetterController.php` | Application list 21-29; interview list 16-19; cover-letter list 12-18 | Tenant members can list other members' application notes, interview notes, and cover-letter content, while corresponding record access paths restrict non-admin members to their own records. Make the visibility model consistent and apply it to list, view, update, and delete operations. | 8/10 |

**Chosen follow-up:** Fix all reported issues. **Status: fixed and regression-tested.** Application and interview lists now scope records to the current user for ordinary members, and cover-letter lists follow the same owner/admin visibility rule. OAuth session regeneration and additional Telescope redaction were added in the same security increment. See `TenantWorkspaceApiTest` for the cross-user regression coverage.

Additional security and privacy work identified by this audit:

- Candidate personal fields and answer text use encrypted casts, but location/professional fields, application notes, recruiter data, activity properties, and uploaded files are not application-encrypted. Private object access is not equivalent to storage encryption. Decide field-level versus managed-disk encryption and document key rotation and recovery.
- `Organization` membership is selected with a request header, but all role definitions and authorization rules are not centralized. Spatie Permission is installed but not integrated into a complete role/permission matrix.
- Horizon and Telescope gates contain no configured administrator identities. They are unavailable outside local rather than operationally restricted to a maintained super-admin role. Telescope production request redaction covers only a subset of sensitive parameters/headers.
- OAuth account linking and login flows need explicit session-regeneration and account-linking tests. Add MFA, recovery codes, session inventory/revocation, failed-login alerting, and security-event retention before public launch.
- Tenant global scopes protect normal Eloquent queries but can be bypassed by raw queries or deliberate scope removal. Foreign keys generally enforce row identity, not same-organization ownership. Add database-level tenant-consistency constraints where feasible and test every tenant-bound relationship.
- Sanctum tokens are issued with wildcard abilities. They expire after 30 days, but token scope control, API documentation, rotation policy, and organization-switch auditing remain.
- Document uploads validate PDF/DOCX MIME/size and use a private disk, but malware scanning, archive-bomb controls, download response hardening, retention, and encrypted backups are not implemented.

### Missing requested product features

- **Public site:** Home, features, pricing, FAQ, blog, contact, about, privacy, terms, cookie, and refund routes now render. Public pages include canonical/OpenGraph/Twitter metadata and JSON-LD; pricing reads configured plan records. The contact form validates and rate-limits submissions and encrypts stored fields. Privacy/terms/cookie/refund content is explicitly marked as draft pending operator and counsel review; a contact inbox, retention/deletion workflow, and Lighthouse 90+ evidence remain absent.
- **Subscriptions:** Stripe checkout/cancel foundations exist. Razorpay and Dodo gateways, a payment interface, coupons, prorations, upgrades/downgrades, robust renewal/failure state transitions, and gateway contract/webhook tests are absent. The seeded plan names (`starter`, `pro`) differ from the requested `Professional` and `Premium`.
- **CRM:** Application tracking is present, but Kanban/table/list/calendar views, robust search/filtering, bulk actions, full timeline editing, and a `Final Round` status are missing.
- **Candidate profile:** Current schema covers a single profile per organization/user, basic contact/professional attributes, skills, education JSON, and certifications JSON. Employment history, achievements, projects, preferences, work authorization, visa status, relocation, and normalized repeatable records are not implemented.
- **Resume/document center:** Multiple documents and version links exist, but unlimited/version lifecycle semantics, preview, tags/search/analytics, expiry, awards/IDs/other document categories, and lifecycle cleanup are incomplete.
- **AI answer library:** Approval and lexical similarity suggestions exist. Semantic search, category management and richer usage stats are limited. Suggestions do not auto-submit, which is the intended safety posture.
- **Interview preparation:** No mock interview, STAR answer, company research, job-description analysis, or practice question bank implementation exists.
- **AI providers:** Gemini, OpenRouter, OpenAI, Claude, and Ollama adapters exist, and credentials use encrypted casts. No configured priority/fallback chain, provider health checks, UI, response policy layer, or provider-specific integration tests exist. Usage accounting does not yet provide a complete cost/budget/latency ledger.
- **Automation:** Portal tracking adapters are disabled and are not browser automation. There is no `AutomationInterface`, Skyvern/Playwright adapter, execution audit model, or explicit approval workflow. Keep submission disabled until separately approved and reviewed.
- **Notifications/admin:** Database notification APIs exist, but event producers and email/browser delivery are incomplete. There is no super-admin, user/subscription administration, revenue/usage analytics, health console, or plan management UI.
- **API platform:** `/api/v1` routes and Sanctum exist. OpenAPI documentation, token abilities, compatibility/version policy, idempotency, public webhook management, and consumer-specific quotas are missing.
- **Commercial/legal readiness:** Public policy drafts and contact handling now exist. A contact inbox, support escalation, data export/deletion workflow, and jurisdiction-specific legal review remain incomplete. Do not treat the draft policy pages as final terms or launch checkout based on them.

### Technical debt

- `WorkspaceController` currently handles multiple pages and write workflows; split these into focused controllers/actions once behavior is covered by feature tests.
- API and Blade workflows duplicate write logic for jobs, documents, and answers. Route both surfaces through shared application services.
- Application and document visibility conventions differ across endpoints. Centralize policies and use them for both collection queries and single-record actions.
- Provider registry and payment/automation extension points are at different maturity levels; define stable contracts and configuration validation before adding more drivers.
- The default plan seed values and plan-name requirements need a migration-backed product/catalog decision rather than ad hoc seed edits.
- Dashboard summary SQL has SQLite/PostgreSQL-specific expressions but no PostgreSQL execution evidence or query-plan/performance regression check.
- Activity logging is manually called from some services/controllers and missing from other CRUD paths. Define the events and actor/tenant fields centrally.

### Database review

**Positive:** foreign keys, tenant-prefixed indexes, application status history, soft deletes for core CRM records, private document metadata, usage events, and unique provider-per-organization constraints are present.

**Risks and actions:**

1. The `candidate_profiles` unique key explicitly caps the design at one profile per user/organization. Repeatable employment, project, preference, authorization, award, and certification records need normalized, tenant-scoped tables.
2. Cross-table foreign keys such as application-to-job/document and interview-to-application do not prove both rows share an `organization_id`. Validate all relationship writes and consider composite tenant-aware foreign keys.
3. Job description, application notes, recruiter contacts, activity properties, and answer questions can contain personal or confidential data. Set retention and deletion policies and avoid collecting unnecessary data.
4. JSON fields are convenient for profile attributes but are difficult to validate, filter, index, evolve, and analyze at scale. Keep flexible metadata as JSON; normalize data that needs search, joins, reporting, or independent lifecycle.
5. Usage-event and activity tables need retention/partitioning strategy and operational indexes for large tenants. Add unique idempotency keys for webhook events and retried metering.
6. Confirm cascade/soft-delete behavior, backup consistency between PostgreSQL and object storage, and migration rollback/forward compatibility on PostgreSQL.

### Hosting and performance review

- `docker-compose.yml` defines app, Nginx, PostgreSQL, Redis, Horizon, and scheduler services. Compose and Docker builds could not be run because Docker is not installed in this environment.
- Docker targets PHP-FPM and relies on an external TLS terminator. Nginx lacks a documented TLS/proxy configuration, security headers, static compression/cache policy, and rate-limit policy. Trust-proxy settings and production `APP_URL` need environment-specific verification.
- Compose health checks do not prove an authenticated application request or queue processing works. Add readiness probes for database/cache and worker health, and validate release ordering/migrations.
- PostgreSQL/Redis are not exposed in Compose, which is a good default. Redis authentication/TLS, managed service settings, network policy, encrypted volumes, secret injection, and resource limits are not configured.
- The Nginx image includes built public assets, while app/Horizon/scheduler share private storage. Horizontal web scaling, shared storage semantics, cache/session key prefixing, and worker sizing need a production topology test.
- No measured evidence exists for `<2s` page load, `<1s` dashboard, or Lighthouse 90+. Add seeded representative datasets, browser performance budgets, and load tests before asserting these targets.
- PHP dependency audit reported no known advisories at review time; `npm audit --omit=dev` reported zero production dependency vulnerabilities. These checks do not replace regular scheduled dependency review.

### Test and CI review

- Existing suite includes auth/profile and tenant-workspace feature tests, including tenant boundary, answer approval, token, dashboard, and free-plan limit cases.
- No 90% coverage gate is configured. Current tests do not establish coverage of billing webhooks, OAuth, payment gateway behavior, private file lifecycle, PostgreSQL-specific SQL, notifications, or browser accessibility.
- CI provisions PostgreSQL and declares PostgreSQL variables, while `phpunit.xml` declares SQLite defaults. Confirm in CI logs that the external variables take precedence, and make the intended database test target explicit.
- No browser/E2E, migration rollback, static analysis, dependency review schedule, container build, SBOM, signed image, deployment/rollback, or restore test is configured.

## Prioritized implementation plan

Deliver in reviewed increments; do not claim production readiness until launch gates are met.

| Increment | Scope | Exit criteria |
|---|---|---|
| 0 — Access and launch blockers | Fix the confirmed collection authorization inconsistency; centralize policies; harden session and Telescope redaction; add access-control regression tests. | **Core finding fixed:** member collection isolation regression tests pass. Broader policy centralization and observability validation remain. |
| 1 — Product audit and contracts | This report; ADRs/contracts for payment and automation; freeze the plan catalog, currency, billing owner, legal jurisdiction, and SLO definitions. | Decisions documented; no credentials or real payment calls in tests. |
| 2 — Public website | Features, pricing, FAQ, blog, contact, about, and reviewed legal pages; metadata, OpenGraph/Twitter, JSON-LD, responsive/accessibility validation. | **Implemented in part:** public pages, static blog posts, configured-plan cards, SEO metadata/schema, and encrypted/rate-limited contact submission are covered by feature tests. Legal pages are drafts; Lighthouse, accessibility, contact administration/retention, and final legal review remain open. |
| 3 — Billing | `PaymentGatewayInterface`; Stripe, Razorpay, Dodo drivers; signed/idempotent webhooks; monthly/annual prices, trials, coupons, plan changes, cancellation/proration, entitlement reconciliation. | Gateway contract tests and sandbox integration tests; webhook replay/idempotency and failure-state tests; reconciliation documented. |
| 4 — CRM/dashboard | Complete statuses, table/list/kanban/calendar, filtering/search/bulk operations, timeline, widgets, source charts, resume performance. | Query budgets and usability tests; dashboard latency measured against seeded PostgreSQL data. |
| 5 — Candidate/profile/document center | Normalized repeatable history and preferences; resume tags/version/preview/analytics; expanded document types, access audit, scanning and retention. | Schema migration/backfill, privacy/deletion tests, private download authorization, restore test. |
| 6 — Answer and interview preparation | Search and approval lifecycle; explicit suggested-answer review; visible mock/practice modules using job/profile inputs; no covert assistance. | Prompt safety/validation tests, human-visible outputs, no auto-submit behavior, privacy review. |
| 7 — AI/automation and notifications | Provider priority/fallback/health/usage; `AutomationInterface` with disabled adapters and explicit approval checkpoints; in-app/email/browser notifications and expiry reminders. | Provider contract and failure tests; no automation submission path enabled by default; delivery/consent tests. |
| 8 — Admin/API/security | Super-admin/roles, subscription/usage/audit health pages; API docs and token scopes; MFA/session monitoring/failed-login signals; security testing. | Independent security review and tenant isolation tests across all surfaces. |
| 9 — Production operations | Docker hardening, migrations/release jobs, CI quality gates, monitoring/alerts, backup/restore, DR, capacity/load tests, deployment and rollback runbooks. | PostgreSQL/Redis staging release; restore rehearsal; load/SLO evidence; operational ownership and alerts. |

**Dependencies:** Complete increment 0 before broadening data exposure. Finalize payment terms and legal review before public checkout. Schema changes for profile/document/CRM need migration/backfill plans before new UIs. Provider and browser automation remain opt-in, observable, and human-supervised.

## Release gates

- Production PostgreSQL and Redis deployment tested, plus documented migration, rollback, backup, restore, and key-rotation procedures.
- Independent security review has no unresolved high/critical findings; tenant isolation is tested on every collection and detail endpoint.
- MFA/recovery, rate limiting, access audit, private document scanning/retention, secret redaction, and incident response are operational.
- Payment gateways pass sandbox webhook replay, cancellation, failure, upgrade, downgrade, trial, and reconciliation tests.
- Coverage threshold is configured and achieved on meaningful domain code; CI includes static analysis, PostgreSQL tests, browser tests, dependency checks, and container build.
- Load, dashboard/page latency, accessibility, and Lighthouse targets are measured on production-like infrastructure. No target is considered met based only on a successful local render.
- Legal pages and data-processing/retention terms are reviewed for the operating jurisdictions.

## Verification after implementation increments

- Full Laravel suite after access-control and public-site changes: **38 tests, 201 assertions passed**.
- Targeted public-page tests: **5 tests**, including encrypted contact fields, recorded consent, rate limiting, invalid-consent rejection, and Free versus sales-led pricing.
- Pint passed on changed PHP files; `npm run build` completed successfully.
- These are local SQLite/build checks only. They do not verify PostgreSQL/Redis, gateway integrations, Lighthouse scores, production access policy, or deployment readiness.
