use reqwest::Client;
use serde::{Deserialize, Serialize};
use serde_json::Value;
use std::fs;
use std::path::PathBuf;

#[derive(Debug, Clone, Serialize, Deserialize)]
pub struct CompanionConfig {
    pub api_url: String,
    pub api_token: String,
    pub organization_id: Option<String>,
}

impl Default for CompanionConfig {
    fn default() -> Self {
        Self {
            api_url: "http://127.0.0.1:8000".to_string(),
            api_token: String::new(),
            organization_id: None,
        }
    }
}

pub fn config_path() -> PathBuf {
    let base = std::env::var("APPDATA")
        .or_else(|_| std::env::var("HOME"))
        .unwrap_or_else(|_| ".".to_string());
    PathBuf::from(base).join("JobPilotCompanion").join("config.json")
}

pub fn load_config() -> CompanionConfig {
    let path = config_path();
    fs::read_to_string(path)
        .ok()
        .and_then(|s| serde_json::from_str(&s).ok())
        .unwrap_or_default()
}

pub fn save_config(cfg: &CompanionConfig) -> Result<(), String> {
    let path = config_path();
    if let Some(parent) = path.parent() {
        fs::create_dir_all(parent).map_err(|e| e.to_string())?;
    }
    let json = serde_json::to_string_pretty(cfg).map_err(|e| e.to_string())?;
    fs::write(path, json).map_err(|e| e.to_string())
}

pub async fn api_request(
    cfg: &CompanionConfig,
    method: reqwest::Method,
    endpoint: &str,
    body: Option<Value>,
) -> Result<Value, String> {
    if cfg.api_token.trim().is_empty() {
        return Err("API token is not configured.".to_string());
    }
    let url = format!("{}/api/v1{}", cfg.api_url.trim_end_matches('/'), endpoint);
    let client = Client::new();
    let mut req = client
        .request(method, &url)
        .header("Accept", "application/json")
        .bearer_auth(cfg.api_token.trim());

    if let Some(org) = &cfg.organization_id {
        if !org.trim().is_empty() {
            req = req.header("X-Organization-ID", org.trim());
        }
    }

    if let Some(json_body) = body {
        req = req.json(&json_body);
    }

    let resp = req.send().await.map_err(|e| e.to_string())?;
    let status = resp.status();
    let text = resp.text().await.map_err(|e| e.to_string())?;
    if !status.is_success() {
        return Err(format!("HTTP {}: {}", status, text));
    }
    serde_json::from_str(&text).map_err(|e| e.to_string())
}
