export async function detectSecurityGate(page) {
  const checks = await page.evaluate(() => {
    const text = (document.body?.innerText || '').toLowerCase();
    const hasCaptchaFrame = Boolean(
      document.querySelector('iframe[src*="recaptcha"], iframe[src*="hcaptcha"], iframe[src*="turnstile"], .g-recaptcha, .h-captcha')
    );
    const hasOtp = /\b(verification code|one-time password|enter otp|2fa|two-factor)\b/i.test(text);
    const hasLogin = Boolean(document.querySelector('input[type="password"]')) &&
      /\b(sign in|log in|login to apply)\b/i.test(text);

    return { hasCaptchaFrame, hasOtp, hasLogin };
  });

  if (checks.hasCaptchaFrame) return 'captcha_required';
  if (checks.hasOtp) return 'otp_required';
  if (checks.hasLogin) return 'login_required';
  return null;
}

export async function extractFormQuestions(page, rootSelector = 'form') {
  return page.evaluate((sel) => {
    const root = document.querySelector(sel) || document.body;
    const elements = Array.from(root.querySelectorAll('input, textarea, select'));
    const questions = [];

    elements.forEach((el, idx) => {
      const style = window.getComputedStyle(el);
      if (style.display === 'none' || style.visibility === 'hidden' || el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.type === 'file') {
        return;
      }

      let labelText = '';
      if (el.id) {
        const labelEl = document.querySelector(`label[for="${CSS.escape(el.id)}"]`);
        if (labelEl) labelText = labelEl.innerText.trim();
      }
      if (!labelText) {
        const parentLabel = el.closest('label');
        if (parentLabel) labelText = parentLabel.innerText.trim();
      }
      if (!labelText) {
        labelText = el.getAttribute('aria-label') || el.getAttribute('placeholder') || el.getAttribute('name') || `Field ${idx + 1}`;
      }

      const options = el.tagName === 'SELECT'
        ? Array.from(el.options).map((o) => o.text.trim()).filter(Boolean)
        : [];

      questions.push({
        id: el.id || el.name || `field_${idx}`,
        selectorIndex: idx,
        label: labelText.replace(/\s+/g, ' ').trim(),
        type: el.tagName === 'SELECT' ? 'select' : (el.type || 'text'),
        required: el.required || el.getAttribute('aria-required') === 'true',
        options,
      });
    });

    return questions;
  }, rootSelector);
}

export async function fillResolvedFields(page, rootSelector, resolvedList, resumePath = null) {
  const filled = {};
  const unresolved = [];

  if (resumePath) {
    const fileInput = page.locator(`${rootSelector} input[type="file"], input[type="file"]`).first();
    if (await fileInput.count()) {
      await fileInput.setInputFiles(resumePath);
      filled.resume = resumePath;
    }
  }

  for (const item of resolvedList) {
    if (!item.answer) {
      if (item.required) unresolved.push(item);
      continue;
    }

    const applied = await page.evaluate(({ sel, idx, answer, type }) => {
      const root = document.querySelector(sel) || document.body;
      const elements = Array.from(root.querySelectorAll('input, textarea, select'));
      const el = elements[idx];
      if (!el) return false;

      if (type === 'select') {
        const lowerAns = String(answer).toLowerCase();
        const option = Array.from(el.options).find(
          (o) => o.text.toLowerCase().includes(lowerAns) || o.value.toLowerCase() === lowerAns
        );
        if (option) {
          el.value = option.value;
          el.dispatchEvent(new Event('change', { bubbles: true }));
          return true;
        }
        return false;
      }

      if (el.type === 'checkbox' || el.type === 'radio') {
        const yes = ['yes', 'true', '1'].includes(String(answer).toLowerCase());
        if (yes && !el.checked) {
          el.click();
        }
        return true;
      }

      el.focus();
      el.value = String(answer);
      el.dispatchEvent(new Event('input', { bubbles: true }));
      el.dispatchEvent(new Event('change', { bubbles: true }));
      return true;
    }, { sel: rootSelector, idx: item.selectorIndex, answer: item.answer, type: item.type });

    if (applied) {
      filled[item.label] = item.answer;
    } else if (item.required) {
      unresolved.push(item);
    }
  }

  return { filled, unresolved };
}
