import { randomBytes } from 'node:crypto';
import { devices, expect, test } from '@playwright/test';
import { logInToAdmin } from '../support.mjs';
import { watch } from './health.mjs';
import { closeMailbox, mailTo, openMailbox } from './mailbox.mjs';
import { WORDS, openShop, orderOf } from './shop.mjs';
import { familyOf, order } from './visit.mjs';

// An order from the first click to the front door, as the customer, whoever packs it and the editor live it. The tests make their own
// product, delivery methods and checkout, and take them away again.

const { defaultBrowserType, ...phone } = devices['Pixel 7'];

const VISITORS = [
  { name: 'on a computer, in English', locale: 'en', use: { viewport: { width: 1280, height: 900 }, locale: 'en-GB' } },
  { name: 'on a phone, in Dutch', locale: 'nl', use: { ...phone, locale: 'nl-NL' } },
];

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

/** As an editor: the list, the search field, the order. */
async function openOrder(email) {
  await admin.goto('/admin/#/shop/orders');
  await admin.reload();
  await admin.getByPlaceholder(/name, email/i).fill(email);
  await admin.getByText(familyOf(email)).first().click();
}

for (const visitor of VISITORS) {
  test.describe(visitor.name, () => {
    test.use(visitor.use);
    const words = WORDS[visitor.locale];

    test('somebody orders, pays, gets a label and follows the parcel in the account', async ({ page }) => {
      const email = `emma-${visitor.locale}-${run}@example.com`;
      const look = watch(page);
      await order(page, { shop, locale: visitor.locale, email, delivery: shop.toTheDoor.name, units: 2, look });
      await mailTo(email, words.confirmation);

      const { id } = await orderOf(admin.request, email);
      const desk = watch(admin);
      await openOrder(email);
      await admin.getByRole('button', { name: /mark as sent/i }).click();
      await expect(admin.getByRole('dialog').getByText(/practice carrier/i)).toBeVisible();
      await desk.isWell('sending it', '[role=dialog]');
      const [label] = await Promise.all([admin.waitForEvent('popup'), admin.getByRole('dialog').getByRole('button', { name: /make label and send/i }).click()]);
      await expect(label.locator('img')).toBeVisible();
      expect(label.url()).toContain(id);
      await label.close();
      const mail = await mailTo(email, words.onItsWay);
      expect(mail.html).toContain('https://example.com/track/PR');

      await page.goto(`/_hive/${visitor.locale}/account`);
      await look.isWell('the door of the account');
      await page.getByLabel(words.email).first().fill(email);
      await page.locator('main button[type=submit]').first().click();
      const link = /https?:\/\/\S+account\/open\/\S+/.exec((await mailTo(email, words.logIn)).text)[0];
      await page.goto(link);
      const enter = page.locator('main form button[type=submit]').first();
      if (await enter.isVisible()) {
        await enter.click();
      }
      await expect(page.getByRole('heading', { name: 'Emma' }).or(page.getByText(email)).first()).toBeVisible();
      await page.goto(`/_hive/${visitor.locale}/account/orders`);
      await look.isWell('the orders');
      await page.locator('main a[href*="account/orders/"]').first().click();
      await expect(page.locator('main a[href^="https://example.com/track/"]').first()).toBeVisible();
      await look.isWell('one order');
    });

    test('somebody collects it near home', async ({ page }) => {
      const email = `point-${visitor.locale}-${run}@example.com`;
      await order(page, { shop, locale: visitor.locale, email, delivery: `${shop.toAPoint.name} · Station Lockers` });
      const { method } = await orderOf(admin.request, email);
      expect(method).toContain('Station Lockers');
    });
  });
}

test('the orders of the day are picked in one round, on a phone', async ({ browser, page }) => {
  const emails = ['first', 'second'].map((one) => `${one}-${run}@example.com`);
  for (const email of emails) {
    const context = await browser.newContext({ locale: 'en-GB' });
    await order(await context.newPage(), { shop, locale: 'en', email, delivery: email.startsWith('first') ? shop.toTheDoor.name : shop.collect.name });
    await context.close();
  }
  await logInToAdmin(page);
  await page.setViewportSize({ width: 390, height: 844 });
  const look = watch(page);
  const references = await Promise.all(emails.map(async (email) => (await orderOf(admin.request, email)).reference));
  await page.goto('/admin/#/shop/picking');
  const waiting = page.getByRole('checkbox');
  await expect(waiting.first()).toBeVisible();
  if (await waiting.first().isChecked()) {
    await waiting.first().uncheck();
  } else {
    await waiting.first().check();
    await waiting.first().uncheck();
  }
  for (const reference of references) {
    await page.locator('label', { hasText: reference }).getByRole('checkbox').check();
  }
  await look.isWell('what waits', '[class*=page]');
  await page.getByRole('button', { name: 'Start picking 2 orders' }).click();
  await expect(page.getByText('0 of 2 products picked').first()).toBeVisible();
  await look.isWell('the round', '[class*=page]');
  await page.getByLabel('Or scan it').fill(shop.sku);
  await page.keyboard.press('Enter');
  await expect(page.getByText(/in box \d: 1 of 2/)).toBeVisible();
  await page.getByRole('button', { name: 'I have all 2' }).click();
  await expect(page.locator('[aria-current=step]')).toContainText('Pack and send');
  await look.isWell('the boxes', '[class*=page]');
  await page.getByRole('button', { name: 'Send this box' }).click();
  const [label] = await Promise.all([page.waitForEvent('popup'), page.getByRole('dialog').getByRole('button', { name: 'Make label and send' }).click()]);
  await expect(label.locator('img')).toBeVisible();
  await page.getByRole('button', { name: 'Ready for the customer' }).click();
  await page.getByRole('dialog').getByRole('button', { name: 'It is ready' }).click();
  await expect(page.getByText('This round is done')).toBeVisible();
  await mailTo(emails[0], /on its way/i);
  await mailTo(emails[1], /ready for you/i);
});

test('an order goes in two parts and what was not there is paid back', async ({ browser }) => {
  const email = `parts-${run}@example.com`;
  const context = await browser.newContext({ locale: 'en-GB' });
  await order(await context.newPage(), { shop, locale: 'en', email, delivery: shop.toTheDoor.name, units: 3 });
  await context.close();
  const desk = watch(admin);
  await openOrder(email);
  await admin.getByRole('button', { name: /mark as sent/i }).click();
  await admin.getByRole('dialog').getByRole('spinbutton').fill('2');
  const [label] = await Promise.all([admin.waitForEvent('popup'), admin.getByRole('dialog').getByRole('button', { name: /make label and send/i }).click()]);
  await label.close();
  expect((await mailTo(email, /on its way/i)).text).toContain('Still to come');
  await expect(admin.getByRole('button', { name: /mark as sent/i })).toBeVisible();

  await admin.getByRole('button', { name: /refund money/i }).click();
  const refund = admin.getByRole('dialog').filter({ hasText: 'Refund money' });
  await refund.getByRole('radio', { name: 'Part of it' }).check();
  await desk.isWell('paying back', '[role=dialog]');
  await refund.getByRole('spinbutton').first().fill('1');
  await refund.getByRole('button', { name: /^refund €/i }).click();
  await expect(refund).toBeHidden();
  await mailTo(email, /refund|money/i);
  // Nothing is left to send, so the order is done.
  await expect(admin.getByRole('button', { name: /mark as sent/i })).toBeHidden();
});

test('a customer calls: the house number is wrong, and no mail ever came', async ({ browser }) => {
  const mistyped = `calls-${run}@exmaple.com`;
  const email = `calls-${run}@example.com`;
  const context = await browser.newContext({ locale: 'en-GB' });
  await order(await context.newPage(), { shop, locale: 'en', email: mistyped, delivery: shop.toTheDoor.name });
  await context.close();
  const desk = watch(admin);
  await openOrder(mistyped);

  await admin.getByRole('button', { name: /correct the address/i }).click();
  const dialog = admin.getByRole('dialog');
  await expect(dialog.getByLabel('Street and house number')).toHaveValue('Prinsengracht 201');
  await desk.isWell('another address', '[role=dialog]');
  await dialog.getByLabel('Street and house number').fill('Prinsengracht 210');
  await dialog.getByRole('button', { name: 'Save the address' }).click();
  await expect(admin.getByText(/to send: .*Prinsengracht 210/i)).toBeVisible();

  await admin.getByRole('button', { name: 'More actions' }).click();
  await admin.getByRole('button', { name: /correct the email address/i }).click();
  await expect(dialog.getByLabel('Email address')).toHaveValue(mistyped);
  await desk.isWell('another email address', '[role=dialog]');
  await dialog.getByLabel('Email address').fill(email);
  await dialog.getByRole('button', { name: 'Save the address' }).click();
  await expect(dialog).toBeHidden();
  await mailTo(email, WORDS.en.confirmation);
});
