import { expect, test } from '@playwright/test';
import { expectNoHorizontalOverflow } from './helpers';

const publicPages = [
  { path: '/', name: 'homepage', text: 'UniLife' },
  { path: '/universities', name: 'universities', text: 'Universit' },
  { path: '/campus-events', name: 'events', text: 'event' },
  { path: '/marketplace', name: 'marketplace', text: 'marketplace' },
  { path: '/student-guides', name: 'guides', text: 'Student' },
  { path: '/tools', name: 'tools', text: 'tool' },
  { path: '/privacy', name: 'privacy', text: 'privacy' },
  { path: '/terms', name: 'terms', text: 'terms' },
];

for (const item of publicPages) {
  test(`public ${item.name} page renders`, async ({ page }) => {
    const response = await page.goto(item.path);
    expect(response?.status(), `${item.path} should return 200`).toBe(200);
    await expect(page.locator('body')).toContainText(new RegExp(item.text, 'i'));
  });
}

test('public navigation links are crawlable and stay on the QA host', async ({ page, baseURL }) => {
  await page.goto('/');
  const targetOrigin = new URL(baseURL ?? 'http://127.0.0.1:8877').origin;
  const rawLinks = await page.locator('a[href]').evaluateAll((nodes) =>
    nodes.map((node) => (node as HTMLAnchorElement).getAttribute('href')).filter(Boolean),
  );
  const links = [...new Set(rawLinks.filter((href) => {
    if (!href || href.startsWith('#') || href.startsWith('//') || href.startsWith('javascript:')) return false;
    return new URL(href, targetOrigin).origin === targetOrigin;
  }))].slice(0, 20);
  expect(links.length).toBeGreaterThan(3);
  for (const href of links.slice(0, 8)) {
    if (!href) continue;
    const response = await page.goto(href);
    expect(response?.status(), `${href} should be crawlable`).toBeLessThan(500);
    expect(new URL(page.url()).origin).toBe(targetOrigin);
  }
});

test('homepage mobile layout has no horizontal overflow', async ({ page, isMobile }) => {
  test.skip(!isMobile, 'mobile viewport project only');
  await page.goto('/');
  await expectNoHorizontalOverflow(page);
});
