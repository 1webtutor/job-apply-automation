import test from 'node:test';
import assert from 'node:assert/strict';
import { detectPortal, PORTAL_CONFIGS } from '../src/portals/adapters.js';

test('detectPortal identifies all 6 prioritized portals', () => {
  assert.equal(detectPortal('https://www.linkedin.com/jobs/view/12345'), 'linkedin');
  assert.equal(detectPortal('https://www.indeed.com/viewjob?jk=abc'), 'indeed');
  assert.equal(detectPortal('https://www.naukri.com/job-listings-123'), 'naukri');
  assert.equal(detectPortal('https://acme.wd5.myworkdayjobs.com/en-US/Careers/job/123'), 'workday');
  assert.equal(detectPortal('https://jobs.lever.co/acme/1234-5678'), 'lever');
  assert.equal(detectPortal('https://boards.greenhouse.io/acme/jobs/12345'), 'greenhouse');
  assert.equal(detectPortal('https://careers.example.com/jobs/1'), 'generic');
});

test('all 6 portal configs define formRoot and submitButton', () => {
  for (const key of ['linkedin', 'indeed', 'naukri', 'workday', 'lever', 'greenhouse']) {
    const cfg = PORTAL_CONFIGS[key];
    assert.ok(cfg, `Missing config for ${key}`);
    assert.ok(cfg.formRoot, `Missing formRoot for ${key}`);
    assert.ok(cfg.submitButton, `Missing submitButton for ${key}`);
  }
});
