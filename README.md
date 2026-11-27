# JobPilot AI — Job Apply Automation & Invisible Interview Helper

A full-stack **Job Application Automation** and **Invisible Interview Helper** platform consisting of:

1. **`Laravel/` — Web Platform & Multi-Tenant API (Laravel 12)**
   - **Auto Job Apply (`/automation`):**
     - Multi-site support for **LinkedIn, Indeed, Naukri, Workday, Lever, Greenhouse**, and external company career sites.
     - **External Form Loader & Auto-Fill:** Fetches external job URLs, extracts form fields, and auto-fills them from your encrypted `CandidateProfile`, approved `AnswerLibraryEntry`, and configured AI provider.
     - **Bulk Multi-Site Queue:** Queue and auto-fill multiple job URLs across different portals in one step.
     - **Auto-Applied Sites & Details Pages:** Tracks all submitted applications with direct links to external job postings and internal application details (`/applications/{id}`).
   - **Interview Helper API (`/api/v1/interview-helper/*`):**
     - Real-time behavioral (STAR), live coding, system design, and HR session endpoints backed by Gemini, OpenRouter, Claude, OpenAI, or Ollama.

2. **`Companion/` — Rust (Tauri 2) Invisible Overlay & Playwright Automation Worker**
   - **Invisible Interview Helper (`Companion/src-tauri/` + `Companion/ui/`):**
     - Uses Windows `SetWindowDisplayAffinity(WDA_EXCLUDEFROMCAPTURE)` so the overlay stays hidden from Zoom, Google Meet, Microsoft Teams, OBS, and screen shares.
     - Global hotkeys: `Ctrl+Shift+Space` (show/hide), `Ctrl+Shift+A` (screen capture), `Ctrl+Shift+X` (click-through ghost mode).
   - **Playwright Worker (`Companion/automation-worker/`):**
     - Runs in **Assisted Auto-Fill** (pauses before submit) or **Automated Apply** mode across LinkedIn, Indeed, Naukri, Workday, Lever, and Greenhouse, automatically pausing on CAPTCHA, OTP, or login gates.

## Quick Start

### Laravel Web App
```powershell
cd Laravel
Copy-Item .env.example .env
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
php artisan key:generate
php artisan migrate --seed
npm ci && npm run build
php artisan serve
```

### Playwright Worker
```powershell
cd Companion\automation-worker
npm install
npx playwright install chromium
npm test
```

### Rust Tauri Companion
```powershell
cd Companion\src-tauri
cargo tauri dev
```
