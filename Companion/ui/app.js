const invoke = window.__TAURI__?.core?.invoke;
const listen = window.__TAURI__?.event?.listen;

let stealthEnabled = true;
let clickThrough = false;
let activeSessionId = null;
let recognition = null;

function setStatus(msg) {
  const el = document.getElementById('status-msg');
  if (el) el.textContent = msg;
}

document.querySelectorAll('.tab').forEach((btn) => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach((t) => t.classList.remove('active'));
    document.querySelectorAll('.panel').forEach((p) => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(`tab-${btn.dataset.tab}`).classList.add('active');
  });
});

document.getElementById('btn-stealth').addEventListener('click', async () => {
  stealthEnabled = !stealthEnabled;
  if (invoke) await invoke('set_stealth_mode', { enabled: stealthEnabled });
  const badge = document.getElementById('stealth-badge');
  badge.textContent = stealthEnabled ? 'INVISIBLE' : 'VISIBLE';
});

document.getElementById('btn-clickthrough').addEventListener('click', async () => {
  clickThrough = !clickThrough;
  if (invoke) await invoke('set_click_through', { enabled: clickThrough });
});

document.getElementById('btn-save-cfg').addEventListener('click', async () => {
  if (!invoke) return;
  await invoke('set_config', {
    config: {
      api_url: document.getElementById('cfg-url').value.trim() || 'http://127.0.0.1:8000',
      api_token: document.getElementById('cfg-token').value.trim(),
      organization_id: document.getElementById('cfg-org').value.trim() || null,
    },
  });
  setStatus('Connection saved.');
});

document.getElementById('btn-session').addEventListener('click', async () => {
  if (!invoke) return;
  const btn = document.getElementById('btn-session');
  if (activeSessionId) {
    await invoke('end_interview_session', { sessionId: activeSessionId });
    activeSessionId = null;
    btn.textContent = 'Start Session';
    return;
  }
  const mode = document.getElementById('interview-mode').value;
  const res = await invoke('start_interview_session', {
    title: `Live ${mode} interview`,
    mode,
  });
  activeSessionId = res.data.id;
  btn.textContent = `End Session (#${activeSessionId})`;
});

async function askHelper(source = 'manual', screenContext = null) {
  if (!invoke) return;
  const mode = document.getElementById('interview-mode').value;
  if (!activeSessionId) {
    const res = await invoke('start_interview_session', { title: `Live ${mode} interview`, mode });
    activeSessionId = res.data.id;
    document.getElementById('btn-session').textContent = `End Session (#${activeSessionId})`;
  }

  const question = document.getElementById('question-input').value.trim() || null;
  const res = await invoke('ask_interview_helper', {
    sessionId: activeSessionId,
    source,
    mode,
    question,
    screenContext,
  });

  const turn = res.data;
  document.getElementById('answer-box').classList.remove('hidden');
  document.getElementById('answer-summary').textContent = turn.answer || '';
  document.getElementById('answer-latency').textContent = turn.latency_ms ? `${turn.latency_ms} ms` : '';

  const bulletsEl = document.getElementById('answer-bullets');
  bulletsEl.innerHTML = '';
  (turn.bullet_points || []).forEach((b) => {
    const li = document.createElement('li');
    li.textContent = b;
    bulletsEl.appendChild(li);
  });

  const codeEl = document.getElementById('answer-code');
  if (turn.code_snippet) {
    codeEl.textContent = turn.code_snippet;
    codeEl.classList.remove('hidden');
  } else {
    codeEl.classList.add('hidden');
  }
}

document.getElementById('btn-ask').addEventListener('click', () => askHelper('manual'));

document.getElementById('btn-capture').addEventListener('click', async () => {
  if (!invoke) return;
  const b64 = await invoke('capture_screen_base64');
  await askHelper('screen', `Captured screen PNG (${b64.length} base64 chars).`);
});

document.getElementById('btn-mic').addEventListener('click', () => {
  const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
  const btn = document.getElementById('btn-mic');
  if (!SpeechRec) {
    setStatus('Web Speech API unavailable; type or paste transcript.');
    return;
  }
  if (recognition) {
    recognition.stop();
    recognition = null;
    btn.textContent = 'Start Mic Listen';
    return;
  }
  recognition = new SpeechRec();
  recognition.continuous = true;
  recognition.interimResults = true;
  recognition.onresult = (e) => {
    const transcript = Array.from(e.results).map((r) => r[0].transcript).join(' ');
    document.getElementById('question-input').value = transcript;
  };
  recognition.start();
  btn.textContent = 'Stop Mic Listen';
});

async function refreshRuns() {
  if (!invoke) return;
  const res = await invoke('list_automation_runs');
  const list = document.getElementById('runs-list');
  list.innerHTML = '';
  (res.data || []).forEach((run) => {
    const div = document.createElement('div');
    div.className = 'run-item';
    div.innerHTML = `<div><strong>${run.portal.toUpperCase()}</strong> · ${run.status}<div><small>${run.job_title || run.job_url}</small></div></div>`;
    if (run.status === 'ready_to_submit' || run.status === 'paused') {
      const btn = document.createElement('button');
      btn.className = 'btn-primary';
      btn.textContent = 'Approve';
      btn.onclick = async () => {
        await invoke('approve_automation_run', { runId: run.id });
        refreshRuns();
      };
      div.appendChild(btn);
    }
    list.appendChild(div);
  });
}

document.getElementById('btn-queue-job').addEventListener('click', async () => {
  if (!invoke) return;
  const jobUrl = document.getElementById('job-url-input').value.trim();
  const mode = document.getElementById('apply-mode').value;
  if (!jobUrl) return;
  await invoke('queue_automation_run', { jobUrl, mode });
  document.getElementById('job-url-input').value = '';
  refreshRuns();
});

document.getElementById('btn-refresh-runs').addEventListener('click', refreshRuns);
document.getElementById('btn-worker-start').addEventListener('click', () => invoke?.('start_automation_worker'));
document.getElementById('btn-worker-stop').addEventListener('click', () => invoke?.('stop_automation_worker'));

if (invoke) {
  invoke('get_config').then((cfg) => {
    document.getElementById('cfg-url').value = cfg.api_url || 'http://127.0.0.1:8000';
    document.getElementById('cfg-token').value = cfg.api_token || '';
    document.getElementById('cfg-org').value = cfg.organization_id || '';
  });
}

if (listen) {
  listen('hotkey-capture-screen', () => document.getElementById('btn-capture').click());
  listen('hotkey-toggle-clickthrough', () => document.getElementById('btn-clickthrough').click());
}
