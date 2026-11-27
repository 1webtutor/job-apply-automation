use tauri::WebviewWindow;

#[cfg(target_os = "windows")]
pub fn apply_capture_exclusion(window: &WebviewWindow, exclude: bool) -> Result<bool, String> {
    use windows::Win32::Foundation::HWND;
    use windows::Win32::UI::WindowsAndMessaging::{
        SetWindowDisplayAffinity, WDA_EXCLUDEFROMCAPTURE, WDA_NONE,
    };

    let hwnd = window.hwnd().map_err(|e| e.to_string())?;
    let affinity = if exclude { WDA_EXCLUDEFROMCAPTURE } else { WDA_NONE };

    unsafe {
        SetWindowDisplayAffinity(HWND(hwnd.0), affinity).map_err(|e| e.to_string())?;
    }
    Ok(exclude)
}

#[cfg(not(target_os = "windows"))]
pub fn apply_capture_exclusion(_window: &WebviewWindow, _exclude: bool) -> Result<bool, String> {
    Ok(false)
}

#[cfg(target_os = "windows")]
pub fn set_click_through(window: &WebviewWindow, enabled: bool) -> Result<bool, String> {
    use windows::Win32::Foundation::HWND;
    use windows::Win32::UI::WindowsAndMessaging::{
        GetWindowLongW, SetWindowLongW, GWL_EXSTYLE, WS_EX_LAYERED, WS_EX_TRANSPARENT,
    };

    let hwnd = window.hwnd().map_err(|e| e.to_string())?;
    let raw_hwnd = HWND(hwnd.0);
    unsafe {
        let mut ex_style = GetWindowLongW(raw_hwnd, GWL_EXSTYLE);
        if enabled {
            ex_style |= (WS_EX_TRANSPARENT.0 | WS_EX_LAYERED.0) as i32;
        } else {
            ex_style &= !(WS_EX_TRANSPARENT.0 as i32);
        }
        SetWindowLongW(raw_hwnd, GWL_EXSTYLE, ex_style);
    }
    Ok(enabled)
}

#[cfg(not(target_os = "windows"))]
pub fn set_click_through(_window: &WebviewWindow, _enabled: bool) -> Result<bool, String> {
    Ok(false)
}
