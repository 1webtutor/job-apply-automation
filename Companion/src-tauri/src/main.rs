#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

mod laravel;
mod stealth;

use base64::{engine::general_purpose, Engine as _};
use laravel::{api_request, load_config, save_config, CompanionConfig};
use reqwest::Method;
use screenshots::Screen;
use serde_json::{json, Value};
use std::io::Cursor;
use std::process::{Child, Command};
use std::sync::Mutex;
use tauri::{Emitter, Manager, State};
use tauri_plugin_global_shortcut::{Code, GlobalShortcutExt, Modifiers, ShortcutState};

struct WorkerState {
    child: Mutex<Option<Child>>,
}

#[tauri::command]
fn get_config() -> CompanionConfig {
    load_config()
}

#[tauri::command]
fn set_config(config: CompanionConfig) -> Result<(), String> {
    save_config(&config)
}

#[tauri::command]
fn set_stealth_mode(window: tauri::WebviewWindow, enabled: bool) -> Result<bool, String> {
    stealth::apply_capture_exclusion(&window, enabled)
}

#[tauri::command]
fn set_click_through(window: tauri::WebviewWindow, enabled: bool) -> Result<bool, String> {
    stealth::set_click_through(&window, enabled)
}

#[tauri::command]
fn capture_screen_base64() -> Result<String, String> {
    let screens = Screen::all().map_err(|e| e.to_string())?;
    let primary = screens.first().ok_or("No screen found")?;
    let image = primary.capture().map_err(|e| e.to_string())?;
    let mut bytes: Vec<u8> = Vec::new();
    image
        .write_to(&mut Cursor::new(&mut bytes), screenshots::image::ImageFormat::Png)
        .map_err(|e| e.to_string())?;
    Ok(general_purpose::STANDARD.encode(bytes))
}

#[tauri::command]
async fn start_interview_session(title: String, mode: String) -> Result<Value, String> {
    let cfg = load_config();
    api_request(
        &cfg,
        Method::POST,
        "/interview-helper/sessions",
        Some(json!({ "title": title, "mode": mode })),
    )
    .await
}

#[tauri::command]
async fn ask_interview_helper(
    session_id: u64,
    source: String,
    mode: String,
    question: Option<String>,
    screen_context: Option<String>,
) -> Result<Value, String> {
    let cfg = load_config();
    api_request(
        &cfg,
        Method::POST,
        &format!("/interview-helper/sessions/{}/ask", session_id),
        Some(json!({
            "source": source,
            "mode": mode,
            "question": question,
            "screen_context": screen_context
        })),
    )
    .await
}

#[tauri::command]
async fn end_interview_session(session_id: u64) -> Result<Value, String> {
    let cfg = load_config();
    api_request(
        &cfg,
        Method::POST,
        &format!("/interview-helper/sessions/{}/end", session_id),
        None,
    )
    .await
}

#[tauri::command]
async fn list_automation_runs() -> Result<Value, String> {
    let cfg = load_config();
    api_request(&cfg, Method::GET, "/automation/runs", None).await
}

#[tauri::command]
async fn queue_automation_run(job_url: String, mode: String) -> Result<Value, String> {
    let cfg = load_config();
    api_request(
        &cfg,
        Method::POST,
        "/automation/runs",
        Some(json!({ "job_url": job_url, "mode": mode })),
    )
    .await
}

#[tauri::command]
async fn approve_automation_run(run_id: u64) -> Result<Value, String> {
    let cfg = load_config();
    api_request(
        &cfg,
        Method::POST,
        &format!("/automation/runs/{}/approve", run_id),
        None,
    )
    .await
}

#[tauri::command]
fn start_automation_worker(state: State<'_, WorkerState>) -> Result<String, String> {
    let mut guard = state.child.lock().map_err(|e| e.to_string())?;
    if let Some(child) = guard.as_mut() {
        if child.try_wait().map_err(|e| e.to_string())?.is_none() {
            return Ok("Worker already running".to_string());
        }
    }

    let cfg = load_config();
    if cfg.api_token.trim().is_empty() {
        return Err("Configure API token first".to_string());
    }

    let mut cmd = Command::new("node");
    cmd.arg("../automation-worker/src/worker.js")
        .arg("--api-url")
        .arg(&cfg.api_url)
        .arg("--token")
        .arg(&cfg.api_token);

    if let Some(org) = &cfg.organization_id {
        if !org.trim().is_empty() {
            cmd.arg("--org-id").arg(org.trim());
        }
    }

    let child = cmd.spawn().map_err(|e| format!("Failed to spawn Playwright worker: {}", e))?;
    *guard = Some(child);
    Ok("Playwright worker started".to_string())
}

#[tauri::command]
fn stop_automation_worker(state: State<'_, WorkerState>) -> Result<String, String> {
    let mut guard = state.child.lock().map_err(|e| e.to_string())?;
    if let Some(mut child) = guard.take() {
        let _ = child.kill();
        return Ok("Playwright worker stopped".to_string());
    }
    Ok("Worker was not running".to_string())
}

fn main() {
    tauri::Builder::default()
        .manage(WorkerState {
            child: Mutex::new(None),
        })
        .plugin(
            tauri_plugin_global_shortcut::Builder::new()
                .with_handler(|app, shortcut, event| {
                    if event.state() != ShortcutState::Pressed {
                        return;
                    }
                    if let Some(window) = app.get_webview_window("overlay") {
                        if shortcut.matches(Modifiers::CONTROL | Modifiers::SHIFT, Code::Space) {
                            if window.is_visible().unwrap_or(true) {
                                let _ = window.hide();
                            } else {
                                let _ = window.show();
                                let _ = window.set_focus();
                            }
                        } else if shortcut.matches(Modifiers::CONTROL | Modifiers::SHIFT, Code::KeyA) {
                            let _ = window.emit("hotkey-capture-screen", ());
                        } else if shortcut.matches(Modifiers::CONTROL | Modifiers::SHIFT, Code::KeyX) {
                            let _ = window.emit("hotkey-toggle-clickthrough", ());
                        }
                    }
                })
                .build(),
        )
        .setup(|app| {
            if let Some(window) = app.get_webview_window("overlay") {
                let _ = stealth::apply_capture_exclusion(&window, true);
            }
            let _ = app.global_shortcut().register("CommandOrControl+Shift+Space");
            let _ = app.global_shortcut().register("CommandOrControl+Shift+A");
            let _ = app.global_shortcut().register("CommandOrControl+Shift+X");
            Ok(())
        })
        .invoke_handler(tauri::generate_handler![
            get_config,
            set_config,
            set_stealth_mode,
            set_click_through,
            capture_screen_base64,
            start_interview_session,
            ask_interview_helper,
            end_interview_session,
            list_automation_runs,
            queue_automation_run,
            approve_automation_run,
            start_automation_worker,
            stop_automation_worker,
        ])
        .run(tauri::generate_context!())
        .expect("error while running JobPilot Companion");
}
