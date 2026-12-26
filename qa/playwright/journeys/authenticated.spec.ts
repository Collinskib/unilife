import { expect, test } from '@playwright/test';
import { login } from './helpers';

test.beforeEach(async ({ page }) => {
  test.skip(
    process.env.QA_ENVIRONMENT !== 'isolated' && process.env.QA_ALLOW_CONTROLLED_LOGIN !== '1',
    'authenticated browser checks require isolation or explicit controlled-login approval',
  );
  await login(page);
});

test('authenticated dashboard and core navigation render', async ({ page }) => {
  await expect(page.getByText('Upcoming Campus Events')).toBeVisible();
  for (const label of ['Events', 'People', 'Sell', 'Study']) {
    await expect(page.getByRole('link', { name: new RegExp(label, 'i') }).first()).toBeVisible();
  }
});

test('events, marketplace, people, study and messages screens load', async ({ page }) => {
  const journeys = [
    ['/events', /campus events|upcoming/i],
    ['/sell', /marketplace|sell|item/i],
    ['/people', /people|student|follow/i],
    ['/study', /study|question|group/i],
    ['/messages', /message|chat|conversation/i],
  ] as const;
  for (const [path, text] of journeys) {
    const response = await page.goto(path);
    expect(response?.status(), `${path} should render`).toBe(200);
    await expect(page.locator('body')).toContainText(text);
  }
});

test('global search accepts edge-case input without a server error', async ({ page }) => {
  const longNeedle = 'algebra '.repeat(80) + '😀';
  const response = await page.goto(`/search?q=${encodeURIComponent(longNeedle)}`);
  expect(response?.status()).toBe(200);
  await expect(page.locator('body')).not.toContainText(/whoops|server error|exception/i);
});

test('authentication protects private screens', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  for (const path of ['/events', '/messages', '/study', '/profile']) {
    await page.goto(path);
    await expect(page).toHaveURL(/\/login/);
  }
  await context.close();
});
