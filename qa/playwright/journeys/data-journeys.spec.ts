import { expect, test } from '@playwright/test';
import { futureLocalDateTime, login } from './helpers';

test.beforeEach(async ({ page }) => {
  test.skip(process.env.QA_ENVIRONMENT !== 'isolated', 'data-modifying journey requires the isolated environment');
  await login(page);
});

test('student can create a public event through the browser journey', async ({ page }) => {
  const title = `QA Regression Event ${Date.now()}`;
  await page.goto('/events/create');
  await page.locator('input[name="title"]').fill(title);
  await page.locator('textarea[name="description"]').fill('Automated QA event created only inside the disposable isolated environment.');
  await page.locator('select[name="category"]').selectOption({ index: 1 });
  await page.locator('input[name="starts_at"]').fill(futureLocalDateTime(3, 14));
  await page.locator('input[name="ends_at"]').fill(futureLocalDateTime(3, 16));
  await page.locator('input[name="venue"]').fill('QA Automation Hall');
  await page.getByRole('button', { name: /publish event/i }).click();
  await expect(page).toHaveURL(/\/events/);
  await expect(page.locator('body')).toContainText(title);
});

test('student can create a marketplace listing through the browser journey', async ({ page }) => {
  const title = `QA Textbook Bundle ${Date.now()}`;
  await page.goto('/sell/create?type=product');
  await page.locator('input[name="title"]').fill(title);
  await page.locator('textarea[name="description"]').fill('Automated QA listing created only inside the disposable isolated environment.');
  await page.locator('input[name="price"]').fill('450');
  await page.locator('select[name="category"]').selectOption({ index: 1 });
  await page.locator('input[name="pickup_location"]').fill('QA campus gate');
  await page.getByRole('button', { name: /publish listing/i }).click();
  await expect(page).toHaveURL(/\/sell/);
  await expect(page.locator('body')).toContainText(title);
});
