import { randomBytes } from 'node:crypto';
import { devices, expect, test } from '@playwright/test';
import { logInToAdmin } from '../support.mjs';
import { watch } from './health.mjs';
import { closeMailbox, mailTo, openMailbox } from './mailbox.mjs';
import { openShop, orderOf, send, withdrawalForm } from './shop.mjs';
import { order } from './visit.mjs';

// What customers do around an order: wait for what is sold out, keep something for later, withdraw, ask a question.

const { defaultBrowserType, ...phone } = devices['Pixel 7'];

const run = randomBytes(3).toString('hex');

let admin;
let shop;

test.use({ ...phone, locale: 'en-GB' });

test.beforeAll(async ({ browser }) => {
  await openMailbox();
  admin = await (await browser.newContext({ viewport: { width: 1280, height: 900 }, isMobile: false })).newPage();
  await logInToAdmin(admin);
  shop = await openShop(admin.request, run);
});

test.afterAll(async () => {
  await shop?.close();
  await admin?.context().close();
  closeMailbox();
});

async function stock(units) {
  const path = `/catalog/products/${shop.id}?locale=en`;
  await send(admin.request, 'PUT', path, { ...(await send(admin.request, 'GET', path)), stock: units });
}

test('who finds it sold out gets a mail when it is back', async ({ page }) => {
  // The shop waits a minute, so an editor can correct a mistake.
  test.setTimeout(180_000);
  const email = `waits-${run}@example.com`;
  const look = watch(page);
  await stock(0);
  await page.goto(`/en/products/${shop.slug}`);
  await look.isWell('a product that is sold out');
  await page.getByLabel(/sold out/i).fill(email);
  await page.getByRole('button', { name: 'Mail me' }).click();
  await expect(page.getByText(`We will mail ${email} once`)).toBeVisible();

  await stock(50);
  const mail = await mailTo(email, /is back/i, 90);
  expect(mail.html).toContain(shop.slug);
});

test('a wish list keeps what somebody likes', async ({ page }) => {
  const look = watch(page);
  await page.goto(`/en/products/${shop.slug}`);
  await page.getByRole('button', { name: 'Keep on my wish list' }).click();
  await page.getByRole('link', { name: 'See my wish list' }).click();
  await expect(page.getByText(`Mug ${run}`).first()).toBeVisible();
  await look.isWell('the wish list');
  await page.getByRole('button', { name: /^remove/i }).first().click();
  await expect(page.getByText('Nothing on your wish list yet.')).toBeVisible();
});

test('somebody withdraws from a purchase, and the shop sees it with the order', async ({ page }) => {
  const email = `regrets-${run}@example.com`;
  await withdrawalForm(admin.request, 'en');
  await order(page, { shop, locale: 'en', email, delivery: shop.toTheDoor.name });
  const { reference } = await orderOf(admin.request, email);

  const look = watch(page);
  await page.goto('/_hive/en/withdraw');
  await look.isWell('withdrawing');
  await page.getByLabel(/your name/i).fill('Emma Jansen');
  await page.getByLabel(/order number/i).fill(reference);
  await page.getByLabel(/email address/i).fill(email);
  await page.getByRole('button', { name: 'Next', exact: true }).click();
  await page.getByRole('button', { name: 'Confirm withdrawal' }).click();
  await expect(page.getByText('We have received your withdrawal')).toBeVisible();
  await look.isWell('withdrawn');
  expect((await mailTo(email, /we received your withdrawal/i)).text).toMatch(/We received this withdrawal on/);
});
