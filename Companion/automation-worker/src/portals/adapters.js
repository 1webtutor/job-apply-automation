import { detectSecurityGate, extractFormQuestions, fillResolvedFields } from './baseAdapter.js';

export const PORTAL_CONFIGS = {
  linkedin: {
    name: 'LinkedIn',
    match: (url) => /linkedin\.com/i.test(url),
    applyTrigger: 'button.jobs-apply-button, button:has-text("Easy Apply")',
    formRoot: '.jobs-easy-apply-modal, form',
    nextButton: 'button[aria-label="Continue to next step"], button:has-text("Next"), button:has-text("Review")',
    submitButton: 'button[aria-label="Submit application"], button:has-text("Submit application")',
    multiStep: true,
  },
  indeed: {
    name: 'Indeed',
    match: (url) => /indeed\.com/i.test(url),
    applyTrigger: 'button#indeedApplyButton, button:has-text("Apply now")',
    formRoot: 'form',
    nextButton: 'button:has-text("Continue"), button:has-text("Next")',
    submitButton: 'button:has-text("Submit your application"), button[type="submit"]',
    multiStep: true,
  },
  naukri: {
    name: 'Naukri',
    match: (url) => /naukri\.com/i.test(url),
    applyTrigger: 'button#apply-button, button:has-text("Apply")',
    formRoot: '.chatbot_DrawerContentWrapper, form',
    nextButton: 'button:has-text("Next"), button:has-text("Save")',
    submitButton: 'button:has-text("Submit"), button:has-text("Apply")',
    multiStep: true,
  },
  workday: {
    name: 'Workday',
    match: (url) => /myworkdayjobs\.com|workday\.com/i.test(url),
    applyTrigger: 'a[data-automation-id="adventureButton"], button:has-text("Apply")',
    formRoot: 'div[data-automation-id="applyFlowPage"], form',
    nextButton: 'button[data-automation-id="bottom-navigation-next-button"]',
    submitButton: 'button[data-automation-id="bottom-navigation-next-button"]:has-text("Submit")',
    multiStep: true,
  },
  lever: {
    name: 'Lever',
    match: (url) => /lever\.co/i.test(url),
    applyTrigger: 'a.postings-btn:has-text("Apply for this job")',
    formRoot: 'form#application-form, form',
    nextButton: null,
    submitButton: 'button#btn-submit, button[type="submit"]',
    multiStep: false,
  },
  greenhouse: {
    name: 'Greenhouse',
    match: (url) => /greenhouse\.io/i.test(url),
    applyTrigger: 'button#apply_button, a:has-text("Apply")',
    formRoot: 'form#application_form, form',
    nextButton: null,
    submitButton: 'input#submit_app, button[type="submit"]',
    multiStep: false,
  },
};

export function detectPortal(url) {
  for (const [key, cfg] of Object.entries(PORTAL_CONFIGS)) {
    if (cfg.match(url)) return key;
  }
  return 'generic';
}

export async function runPortalApplication({ page, run, rules, client, resumePath }) {
  const portalKey = PORTAL_CONFIGS[run.portal] ? run.portal : detectPortal(run.job_url);
  const cfg = PORTAL_CONFIGS[portalKey] || {
    name: 'Generic',
    applyTrigger: 'button:has-text("Apply"), a:has-text("Apply")',
    formRoot: 'form',
    nextButton: 'button:has-text("Next"), button:has-text("Continue")',
    submitButton: 'button[type="submit"], input[type="submit"]',
    multiStep: true,
  };

  await page.goto(run.job_url, { waitUntil: 'domcontentloaded', timeout: 45000 });

  const gate = await detectSecurityGate(page);
  if (gate) {
    return { status: 'paused', pause_reason: gate, filled_fields: {}, unresolved_questions: [] };
  }

  if (cfg.applyTrigger) {
    const trigger = page.locator(cfg.applyTrigger).first();
    if (await trigger.count()) {
      await trigger.click().catch(() => {});
      await page.waitForTimeout(1200);
    }
  }

  const allFilled = {};
  const allUnresolved = [];
  const maxSteps = cfg.multiStep ? 8 : 1;

  for (let step = 0; step < maxSteps; step++) {
    const stepGate = await detectSecurityGate(page);
    if (stepGate) {
      return { status: 'paused', pause_reason: stepGate, filled_fields: allFilled, unresolved_questions: allUnresolved };
    }

    const questions = await extractFormQuestions(page, cfg.formRoot);
    if (questions.length > 0) {
      const resolved = await client.resolveQuestions(
        questions.map((q) => ({ id: q.id, label: q.label, type: q.type, options: q.options })),
        `${run.job_title || ''} at ${run.company_name || ''}`.trim()
      );

      const merged = questions.map((q, idx) => ({
        ...q,
        ...(resolved[idx] || {}),
      }));

      const { filled, unresolved } = await fillResolvedFields(page, cfg.formRoot, merged, step === 0 ? resumePath : null);
      Object.assign(allFilled, filled);
      allUnresolved.push(...unresolved);
    }

    const submitBtn = page.locator(cfg.submitButton).first();
    if (await submitBtn.count() && await submitBtn.isVisible().catch(() => false)) {
      const shouldPause =
        run.mode === 'assisted' ||
        rules.pause_before_submit ||
        (rules.pause_on_unknown_questions && allUnresolved.length > 0);

      if (shouldPause) {
        return {
          status: 'ready_to_submit',
          pause_reason: allUnresolved.length > 0 ? 'missing_fields' : 'review_before_submit',
          filled_fields: allFilled,
          unresolved_questions: allUnresolved,
        };
      }

      await submitBtn.click();
      await page.waitForTimeout(1500);
      return {
        status: 'submitted',
        pause_reason: null,
        filled_fields: allFilled,
        unresolved_questions: allUnresolved,
      };
    }

    if (cfg.nextButton) {
      const nextBtn = page.locator(cfg.nextButton).first();
      if (await nextBtn.count() && await nextBtn.isVisible().catch(() => false)) {
        await nextBtn.click();
        await page.waitForTimeout(1200);
        continue;
      }
    }

    break;
  }

  return {
    status: 'ready_to_submit',
    pause_reason: 'review_before_submit',
    filled_fields: allFilled,
    unresolved_questions: allUnresolved,
  };
}
