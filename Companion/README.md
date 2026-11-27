# JobPilot AI — Rust Desktop Companion & Automation Worker

This directory contains the two desktop components that connect to your `Laravel` backend via Sanctum API:

1. **Rust Tauri 2 Companion (`src-tauri/` + `ui/`):**
   - **Invisible Interview Helper Overlay:** Uses Windows `SetWindowDisplayAffinity(WDA_EXCLUDEFROMCAPTURE)` so it is excluded from Zoom, Google Meet, Microsoft Teams, OBS, and screen captures.
   - **Global Hotkeys:**
     - `Ctrl+Shift+Space`: Show / Hide overlay
     - `Ctrl+Shift+A`: Capture screen & analyze coding/interview prompt
     - `Ctrl+Shift+X`: Toggle click-through ghost mode
   - **Live Mic & Structured Answers:** Behavioral (STAR), Live Coding, System Design, and HR modes backed by your Laravel `CandidateProfile`, `AnswerLibrary`, and configured AI provider.

2. **Playwright Job Automation Worker (`automation-worker/`):**
   - Supports **both** **Assisted Auto-Fill** (fills fields and pauses before Submit) and **Automated Apply Queue** (configurable rules in Laravel `/automation`).
   - Portal adapters for **LinkedIn**, **Indeed**, **Naukri**, **Workday**, **Lever**, and **Greenhouse**.
   - Never bypasses CAPTCHA, OTP, or login walls—automatically pauses and notifies you in the companion app.

## Setup

### 1. Playwright Automation Worker
```powershell
cd Companion\automation-worker
npm install
npx playwright install chromium
npm test
```

### 2. Rust Tauri Companion
Requires Rust (`rustup` / `cargo`) and WebView2 (preinstalled on Windows 11):
```powershell
cd Companion\src-tauri
cargo tauri dev
```
