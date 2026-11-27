import os from 'node:os';
import path from 'node:path';
import { chromium } from 'playwright';
import { LaravelClient } from './laravelClient.js';
import { runPortalApplication } from './portals/adapters.js';

function parseArgs(argv) {
  const args = {};
  for (let i = 2; i < argv.length; i++) {
    const a = argv[i];
    if (a.startsWith('--')) {
      const key = a.slice(2);
      const next = argv[i + 1];
      if (!next || next.startsWith('--')) {
        args[key] = true;
      } else {
        args[key] = next;
        i++;
      }
    }
  }
  return args;
}

async function processRun(client, run, rules, context) {
  await client.updateRun(run.id, {
    status: 'running',
    log_message: `Opening ${run.portal} in Chromium (${run.mode} mode)...`,
  });

  const resumePath = await client.downloadResumeToTemp(run.resume_document_id).catch(() => null);
  const page = await context.newPage();

  try {
    const result = await runPortalApplication({ page, run, rules, client, resumePath });
    await client.updateRun(run.id, {
      ...result,
      log_message: `Run finished with status: ${result.status}${result.pause_reason ? ` (${result.pause_reason})` : ''}`,
    });
    return result;
  } catch (err) {
    await client.updateRun(run.id, {
      status: 'failed',
      error_message: err.message,
      log_message: `Automation error: ${err.message}`,
    });
    throw err;
  } finally {
    if (run.mode === 'auto') {
      await page.close().catch(() => {});
    }
  }
}

async function main() {
  const args = parseArgs(process.argv);
  const baseUrl = args['api-url'] || process.env.JOBPILOT_API_URL || 'http://127.0.0.1:8000';
  const token = args.token || process.env.JOBPILOT_API_TOKEN;
  const organizationId = args['org-id'] || process.env.JOBPILOT_ORG_ID || null;

  if (!token) {
    console.error('Missing API token. Pass --token <sanctum-token> or set JOBPILOT_API_TOKEN.');
    process.exit(1);
  }

  const client = new LaravelClient({ baseUrl, token, organizationId });
  const userDataDir = path.join(os.homedir(), '.jobpilot-companion', 'browser-profile');
  const context = await chromium.launchPersistentContext(userDataDir, {
    headless: Boolean(args.headless),
    viewport: { width: 1366, height: 860 },
  });

  const rules = await client.getRules();

  if (args.once) {
    const run = await client.claimPendingRun();
    if (!run) {
      console.log(JSON.stringify({ status: 'idle', message: 'No queued automation runs.' }));
      await context.close();
      return;
    }
    const result = await processRun(client, run, rules, context);
    console.log(JSON.stringify({ run_id: run.id, ...result }));
    if (result.status === 'submitted') {
      await context.close();
    }
    return;
  }

  console.log('JobPilot Playwright worker polling for queued runs...');
  while (true) {
    try {
      const run = await client.claimPendingRun();
      if (run) {
        const latestRules = await client.getRules();
        await processRun(client, run, latestRules, context);
      }
    } catch (err) {
      console.error('Worker poll error:', err.message);
    }
    await new Promise((r) => setTimeout(r, 4000));
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
