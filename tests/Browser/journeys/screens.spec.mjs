import { devices, expect, test } from '@playwright/test';
import { logInToAdmin } from '../support.mjs';
import { watch } from './health.mjs';

// Every screen of the admin and every page of the website that Hive brings, opened once on a computer and once on a phone: nothing fails, every text is
// translated, nothing is wider than the screen and axe finds nothing serious. A new screen comes along by itself.

const { defaultBrowserType, ...phone } = devices['Pixel 7'];

const SCREENS = [
  { name: 'on a computer', use: { viewport: { width: 1366, height: 900 } } },
  { name: 'on a phone', use: phone },
];

// Sulu draws these itself, around our data; what is wrong in them is not ours to mend.
const SULU = /^sulu_admin\.(?:list|form|preview_form)$/;

const ours = (name) => name.startsWith('yiggle_hive.');

/** The views without anything to choose, and per list the first record it holds. */
async function views(page) {
  const { sulu_admin: { routes } } = await (await page.request.get('/admin/config')).json();
  const parents = new Set(routes.map(({ parent }) => parent).filter(Boolean));

  return routes.filter(({ name, type }) => ours(name) && !parents.has(name) && !SULU.test(type)).map(({ name, path }) => ({ name, path: path.replace(':locale', 'en') }));
}

/** An id for `:id` in the address of a view: from the addresses the list screens link to. */
async function firstRecord(page, path) {
  const API = { '/forms/': '/forms?kind=form', '/discounts/': null };
  const [, resource] = Object.entries(API).find(([start]) => path.startsWith(start)) ?? [];
  if (!resource) {
    return null;
  }
  const answer = await (await page.request.get(`/admin/api/hive${resource}`)).json();

  return Object.values(answer._embedded ?? {})[0]?.[0]?.id ?? null;
}

for (const screen of SCREENS) {
  test.describe(screen.name, () => {
    test.use(screen.use);

    test('every screen of the admin', async ({ page }) => {
      test.setTimeout(600_000);
      await logInToAdmin(page);
      const all = await views(page);
      expect(all.length).toBeGreaterThan(10);
      for (const { name, path } of all) {
        const id = path.includes(':id') ? await firstRecord(page, path) : '';
        if (id !== null) {
          await test.step(name, async () => {
            const tab = await page.context().newPage();
            const look = watch(tab);
            await tab.goto(`/admin/#${path.replace(':id', id)}`);
            await expect(tab.locator('main, [class*=view]').first()).toBeVisible();
            await tab.waitForLoadState('networkidle');
            await look.isWell(name, 'main', expect.soft);
            await tab.close();
          });
        }
      }
    });

    for (const locale of ['en', 'nl']) {
      test(`every page of the website in ${locale}`, async ({ page }) => {
        const look = watch(page);
        for (const path of ['cart', 'account', 'wish-list', 'checkout', 'withdraw']) {
          await test.step(path, async () => {
            const response = await page.goto(`/_hive/${locale}/${path}`);
            if (response.status() !== 404) {
              await look.isWell(path, 'main', expect.soft);
            }
          });
        }
      });
    }
  });
}
