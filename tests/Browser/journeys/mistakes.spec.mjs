import { randomBytes } from 'node:crypto';
import { devices, expect, test } from '@playwright/test';
import { logInToAdmin } from '../support.mjs';
import { watch } from './health.mjs';
import { closeMailbox, openMailbox } from './mailbox.mjs';
import { openShop, send } from './shop.mjs';

// Somebody who does everything wrong: clicks twice, goes back, opens two tabs, types nonsense, and an editor who presses whatever there is. They may
// be told no; they never get an error page, a script that stops or a second order.

const { defaultBrowserType, ...phone } = devices['Pixel 7'];

const run = randomBytes(3).toString('hex');

let admin;
let shop;

test.beforeAll(async ({ browser }) => {
  await openMailbox();
  admin = await (await browser.newContext()).newPage();
  await logInToAdmin(admin);
  shop = await openShop(admin.request, run);
});

test.afterAll(async () => {
  await shop?.close();
  await admin?.context().close();
  closeMailbox();
});

const ordersOf = async (email) => Object.values((await send(admin.request, 'GET', `/shop/orders?search=${encodeURIComponent(email)}&chip=all`))._embedded)[0];

async function fillCart(page, units = 1) {
  await page.goto(`/en/products/${shop.slug}`);
  await page.locator('input[type=number]').first().fill(String(units));
  await page.getByRole('button', { name: 'Add to cart' }).first().click();
  await expect(page.getByText(/is in your cart/).first()).toBeVisible();
}

async function details(page, email) {
  await page.goto('/_hive/en/checkout');
  for (const [label, value] of [['First name', 'Emma'], ['Last name', 'Jansen'], [/email address/i, email], [/street/i, 'Prinsengracht 201'], [/postal code/i, '1016 HB'], ['City', 'Amsterdam']]) {
    await page.getByLabel(label).first().fill(value);
  }
  await page.getByRole('button', { name: 'Next', exact: true }).click();
  await expect(page.getByRole('button', { name: 'Order and pay' })).toBeVisible();
  await page.getByText(shop.toTheDoor.name).first().click();
  await page.getByLabel(/agree/i).first().check({ force: true });
}

test.describe('a customer', () => {
  test.use({ ...phone, locale: 'en-GB' });

  test('clicks twice on Order and pay, and has one order', async ({ page }) => {
    const email = `twice-${run}@example.com`;
    const look = watch(page);
    await fillCart(page);
    await details(page, email);
    await page.getByRole('button', { name: 'Order and pay' }).dblclick();
    await page.getByRole('button', { name: 'Paid' }).dblclick();
    await expect(page.getByText('We have received your order').first()).toBeVisible();
    await look.isWell('the thanks');
    expect(await ordersOf(email)).toHaveLength(1);
  });

  test('goes back after paying and orders again by mistake, without paying twice', async ({ page }) => {
    const email = `back-${run}@example.com`;
    const look = watch(page, { expected: ['/_hive/'] });
    await fillCart(page);
    await details(page, email);
    await page.getByRole('button', { name: 'Order and pay' }).click();
    await page.getByRole('button', { name: 'Paid' }).click();
    await expect(page.getByText('We have received your order').first()).toBeVisible();
    await page.goBack();
    await page.goBack().catch(() => {});
    await page.reload();
    await look.isWell('the way back');
    const again = page.getByRole('button', { name: 'Order and pay' });
    if (await again.isVisible().catch(() => false)) {
      await again.click();
      await page.waitForLoadState('networkidle');
      await look.isWell('ordering again');
    }
    expect((await ordersOf(email)).filter((order) => order.stateKey === 'paid')).toHaveLength(1);
  });

  test('cancels the payment, tries again and pays', async ({ page }) => {
    const email = `cancels-${run}@example.com`;
    const look = watch(page);
    await fillCart(page);
    await details(page, email);
    await page.getByRole('button', { name: 'Order and pay' }).click();
    await page.getByRole('button', { name: 'Cancelled' }).click();
    await look.isWell('a payment that was cancelled');
    await page.getByRole('button', { name: /pay|try again/i }).or(page.getByRole('link', { name: /pay|try again/i })).first().click();
    await page.getByRole('button', { name: 'Paid' }).click();
    await expect(page.getByText('We have received your order').first()).toBeVisible();
  });

  test('empties the cart in another tab while ordering', async ({ page, context }) => {
    const look = watch(page, { expected: ['/_hive/'] });
    await fillCart(page);
    await details(page, `tabs-${run}@example.com`);
    const other = await context.newPage();
    await other.goto('/_hive/en/cart');
    await other.getByRole('button', { name: /^remove/i }).first().click();
    await expect(other.getByText(/your cart is empty/i).first()).toBeVisible();
    await page.getByRole('button', { name: 'Order and pay' }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('button', { name: 'Paid' })).toBeHidden();
    await look.isWell('an order without anything in it');
    expect(await ordersOf(`tabs-${run}@example.com`)).toHaveLength(0);
  });

  test('types nonsense everywhere and reads what to do', async ({ page }) => {
    const look = watch(page, { expected: ['/_hive/'] });
    await fillCart(page);
    await page.goto('/_hive/en/cart');
    for (const units of ['0', '-4', '99999999', '1.5', '']) {
      await page.locator('input[type=number]').first().fill(units).catch(() => {});
      await page.keyboard.press('Enter');
      await page.waitForLoadState('networkidle');
      await look.isWell(`a cart with "${units}" units`);
      if (await page.locator('input[type=number]').count() === 0) {
        await fillCart(page);
        await page.goto('/_hive/en/cart');
      }
    }
    await page.goto('/_hive/en/checkout');
    await page.getByRole('button', { name: 'Next', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await look.isWell('nothing filled in');
    for (const field of await page.locator('main input:visible:not([type=checkbox]):not([type=radio])').all()) {
      await field.fill('💥 <b>x</b> \'";--'.repeat(20)).catch(() => {});
    }
    await page.getByRole('button', { name: 'Next', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await look.isWell('nonsense filled in');
    await expect(page.getByRole('button', { name: 'Order and pay' })).toBeHidden();
  });
});

/** The same clicks every time, so what goes wrong can be done again: `HIVE_BROWSER_SEED` chooses others. */
function dice(seed) {
  let state = seed;

  return (below) => {
    state = (state * 1_103_515_245 + 12_345) % 2_147_483_648;

    return Math.floor((state / 2_147_483_648) * below);
  };
}

const NONSENSE = ['', '-1', '💥 <b>x</b>', '99999999999', 'x'.repeat(300), '2026-13-45', '%00'];

test('an editor presses whatever there is', async ({ browser }) => {
  test.setTimeout(1_200_000);
  const roll = dice(Number(process.env.HIVE_BROWSER_SEED ?? 1));
  const { sulu_admin: { routes } } = await (await admin.request.get('/admin/config')).json();
  const parents = new Set(routes.map(({ parent }) => parent).filter(Boolean));
  const screens = routes.filter(({ name, path }) => name.startsWith('yiggle_hive.') && !parents.has(name) && !path.includes(':id'));
  for (const { name, path } of screens) {
    await test.step(name, async () => {
      const context = await browser.newContext({ storageState: await admin.context().storageState(), acceptDownloads: false });
      const page = await context.newPage();
      page.on('dialog', (dialog) => dialog.dismiss().catch(() => {}));
      context.on('page', (popup) => popup !== page && popup.close().catch(() => {}));
      const look = watch(page, { expected: ['/admin/api/', '/admin/preview'], onlyBroken: true });
      const did = [];
      await page.goto(`/admin/#${path.replace(':locale', 'en')}`);
      await page.waitForLoadState('networkidle');
      for (let step = 0; step < Number(process.env.HIVE_BROWSER_CLICKS ?? 15); step += 1) {
        // Whoever logs out ends the session of every screen that follows.
        const all = page.locator('button:visible:enabled:not(:has-text("Log out")), [role=button]:visible, main a:visible, [role=dialog] input:visible, main input:visible, main select:visible, main textarea:visible');
        const count = await all.count();
        if (count === 0) {
          break;
        }
        const one = all.nth(roll(count));
        const what = await one.evaluate((element) => `${element.tagName} ${(element.getAttribute('aria-label') ?? element.innerText ?? element.name ?? '').slice(0, 40)}`).catch(() => '');
        did.push(what);
        await (/^(INPUT|TEXTAREA)/.test(what) ? one.fill(NONSENSE[roll(NONSENSE.length)], { timeout: 700 }).catch(() => one.click({ timeout: 700, force: true })) : one.click({ timeout: 700 })).catch(() => {});
        await page.waitForTimeout(120);
      }
      await page.waitForTimeout(400);
      look.isWhole(`${name}: ${did.join(' > ')}`);
      await context.close();
    });
  }
});
