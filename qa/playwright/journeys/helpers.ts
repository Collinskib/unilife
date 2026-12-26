import { expect, type Page } from '@playwright/test';

export const QA_EMAIL = process.env.QA_USER_EMAIL ?? 'qa@uni.test';
export const QA_PASSWORD = process.env.QA_USER_PASSWORD ?? 'UniLifeQa@2026';

export async function login(page: Page): Promise<void> {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(QA_EMAIL);
  await page.locator('input[name="password"]').fill(QA_PASSWORD);
  await page.getByRole('button', { name: /^log in$/i }).click();
  await expect(page).toHaveURL(/\/events/);
  await expect(page.getByText('Your Campus Life', { exact: false })).toBeVisible();
}

export async function expectNoHorizontalOverflow(page: Page): Promise<void> {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(overflow, 'page should not horizontally overflow').toBeLessThanOrEqual(2);
}

export function futureLocalDateTime(daysAhead: number, hour: number): string {
  const date = new Date(Date.now() + daysAhead * 24 * 60 * 60 * 1000);
  date.setHours(hour, 0, 0, 0);
  const pad = (value: number) => String(value).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}
