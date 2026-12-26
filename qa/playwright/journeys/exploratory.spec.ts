import { expect, test } from '@playwright/test';
import { login } from './helpers';

test.beforeEach(async () => {
  test.skip(process.env.QA_ENVIRONMENT !== 'isolated', 'exploratory probes require the isolated environment');
});

test('@exploratory invalid login is rejected without exposing implementation details', async ({ page }) => {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill('qa-nonexistent@example.test');
  await page.locator('input[name="password"]').fill('definitely-wrong-password');
  await page.getByRole('button', { name: /^log in$/i }).click();
  await expect(page).toHaveURL(/\/login/);
  await expect(page.locator('body')).not.toContainText(/stack trace|exception|sqlstate|whoops/i);
});

test('@exploratory unknown routes render controlled error page', async ({ page }) => {
  const response = await page.goto('/qa-route-that-should-not-exist');
  expect([404, 410]).toContain(response?.status());
  await expect(page.locator('body')).not.toContainText(/stack trace|exception|sqlstate/i);
});

test('@exploratory malicious-looking search text is reflected safely', async ({ page }) => {
  await login(page);
  const payload = '<script>window.__qaXss=1</script>';
  await page.goto(`/search?q=${encodeURIComponent(payload)}`);
  expect(await page.evaluate(() => (window as unknown as { __qaXss?: number }).__qaXss)).toBeUndefined();
  await expect(page.locator('body')).not.toContainText(/server error|sqlstate/i);
});

test('@exploratory authenticated pages remain usable at a narrow mobile viewport', async ({ page, isMobile }) => {
  test.skip(!isMobile, 'mobile viewport project only');
  await login(page);
  for (const path of ['/events', '/sell', '/study', '/messages']) {
    const response = await page.goto(path);
    expect(response?.status(), `${path} should render on mobile`).toBe(200);
    await expect(page.locator('#appbnav')).toBeVisible();
  }
});
