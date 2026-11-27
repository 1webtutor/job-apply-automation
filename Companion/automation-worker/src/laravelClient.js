import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';

export class LaravelClient {
  constructor({ baseUrl, token, organizationId = null }) {
    this.baseUrl = baseUrl.replace(/\/+$/, '');
    this.token = token;
    this.organizationId = organizationId;
  }

  async request(endpoint, { method = 'GET', body = null } = {}) {
    const headers = {
      Accept: 'application/json',
      Authorization: `Bearer ${this.token}`,
    };
    if (this.organizationId) {
      headers['X-Organization-ID'] = String(this.organizationId);
    }
    if (body !== null) {
      headers['Content-Type'] = 'application/json';
    }

    const res = await fetch(`${this.baseUrl}/api/v1${endpoint}`, {
      method,
      headers,
      body: body !== null ? JSON.stringify(body) : undefined,
    });

    if (!res.ok) {
      const text = await res.text();
      throw new Error(`Laravel API ${method} ${endpoint} failed (${res.status}): ${text}`);
    }

    return res.status === 204 ? null : res.json();
  }

  getRules() {
    return this.request('/automation/rules').then((r) => r.data);
  }

  getProfile() {
    return this.request('/profile').then((r) => r.data ?? r);
  }

  claimPendingRun() {
    return this.request('/automation/runs/pending').then((r) => r.data);
  }

  updateRun(runId, payload) {
    return this.request(`/automation/runs/${runId}`, {
      method: 'PATCH',
      body: payload,
    }).then((r) => r.data);
  }

  resolveQuestions(questions, jobContext = null) {
    return this.request('/automation/answers/resolve', {
      method: 'POST',
      body: { questions, job_context: jobContext },
    }).then((r) => r.data);
  }

  async downloadResumeToTemp(documentId) {
    if (!documentId) return null;
    const headers = { Authorization: `Bearer ${this.token}` };
    if (this.organizationId) {
      headers['X-Organization-ID'] = String(this.organizationId);
    }

    const res = await fetch(`${this.baseUrl}/api/v1/documents/${documentId}/download`, { headers });
    if (!res.ok) {
      throw new Error(`Resume download failed (${res.status})`);
    }

    const disp = res.headers.get('content-disposition') || '';
    const match = /filename="?([^"]+)"?/i.exec(disp);
    const filename = match ? match[1] : `resume-${documentId}.pdf`;
    const targetPath = path.join(os.tmpdir(), `jobpilot-${Date.now()}-${filename}`);
    const buffer = Buffer.from(await res.arrayBuffer());
    await fs.writeFile(targetPath, buffer);
    return targetPath;
  }
}
