import { expect, test } from '@playwright/test';
import { logInToAdmin } from './support.mjs';

// The business settings by keyboard only: jump to the VAT section, add a rate from a date, remove it again through
// the confirmation dialog. Needs Commerce enabled in the host project.
const RATES = '/admin/api/hive/shop-settings/shop/tax-rates';

/** Presses Tab until the focused element matches, so every step is reachable without a mouse. */
async function tabTo(page, matches, description) {
  for (let presses = 0; presses < 150; presses += 1) {
    await page.keyboard.press('Tab');
    if (await page.evaluate(matches)) {
      return;
    }
  }
  throw new Error(`${description} cannot be reached with Tab.`);
}

function inDays(days) {
  const date = new Date();
  date.setDate(date.getDate() + days);

  return date;
}

test('an administrator adds and removes a VAT rate with the keyboard only', async ({ page }) => {
  await logInToAdmin(page);
  const before = await (await page.request.get(RATES)).json();
  test.skip(before.categories?.length === 0, 'The seller country has no VAT rates.');

  await page.goto('/admin/#/shop-settings/details?id=shop');
  await expect(page.getByText(/You charge tax|You do not charge tax/).first()).toBeVisible();

  // The index jumps to the tax section; the rates sit right below its switch.
  await tabTo(page, () => document.activeElement?.closest('nav') !== null
    && /^Tax/.test(document.activeElement?.textContent ?? ''), 'The tax entry in the index');
  await page.keyboard.press('Enter');
  const charges = page.getByRole('switch', { name: 'You charge tax' });
  await expect(charges).toBeVisible();
  // A new shop charges no tax yet; the rates show once the switch is on.
  if (await charges.getAttribute('aria-checked') !== 'true') {
    await charges.focus();
    await page.keyboard.press('Space');
  }
  const rates = page.getByRole('group', { name: /Tax rates in/ });
  await expect(rates).toBeVisible();

  await tabTo(page, () => document.activeElement?.textContent === 'Add rate', 'The add rate button');
  await page.keyboard.press('Enter');
  await expect(rates.getByRole('combobox', { name: 'Rate type' })).toBeFocused();
  await tabTo(page, () => document.activeElement?.getAttribute('inputmode') === 'decimal', 'The rate field');
  await page.keyboard.type('5.5');
  // Sulu's date picker puts its calendar button before the text field.
  await tabTo(page, () => document.activeElement?.getAttribute('placeholder') === 'MM/DD/YYYY', 'The start date field');
  await page.keyboard.press('ControlOrMeta+A');
  const start = inDays(200);
  await page.keyboard.type(`${String(start.getMonth() + 1).padStart(2, '0')}/${String(start.getDate()).padStart(2, '0')}/${start.getFullYear()}`);
  // The picker takes the typed date when the field is left; the next stop is the add button.
  await page.keyboard.press('Tab');
  await expect(page.getByRole('button', { name: 'Add rate' })).toBeFocused();

  const added = page.waitForResponse((response) => response.url().endsWith(RATES) && response.request().method() === 'POST');
  await page.keyboard.press('Enter');
  expect((await added).status()).toBe(201);
  await expect(page.getByRole('status').filter({ hasText: 'becomes 5.5%' })).toBeVisible();
  await expect(rates.getByRole('listitem').filter({ hasText: '5.5%' }).getByText('Set by you')).toBeVisible();

  await tabTo(page, () => /^Remove .* 5\.5% from /.test(document.activeElement?.getAttribute('aria-label') ?? ''), 'The remove button');
  await page.keyboard.press('Enter');
  const dialog = page.getByRole('dialog', { name: 'Remove this rate?' });
  await expect(dialog).toBeVisible();
  await expect(dialog.getByRole('button', { name: 'Cancel' })).toBeFocused();

  await page.keyboard.press('Tab');
  const removed = page.waitForResponse((response) => response.url().includes(`${RATES}/`) && response.request().method() === 'DELETE');
  await page.keyboard.press('Enter');
  expect((await removed).ok()).toBeTruthy();
  await expect(dialog).toBeHidden();
  await expect(rates.getByRole('listitem').filter({ hasText: '5.5%' })).toHaveCount(0);
});

// Which bank fields show hangs on a list of countries that comes with the settings.
test('the bank fields of other countries only show there', async ({ page }) => {
  await logInToAdmin(page);
  const show = async (country) => {
    await page.route('**/admin/api/hive/shop-settings/shop*', async (route) => {
      const response = await route.fetch();
      await route.fulfill({ response, json: { ...await response.json(), country } });
    });
    await page.goto('/admin/#/shop-settings/details?id=shop');
    await page.reload();
    await expect(page.getByText('Bank account', { exact: true })).toBeVisible();
  };

  await show('DE');
  await expect(page.getByText('Bank code', { exact: true })).toHaveCount(0);
  await page.unrouteAll();
  await show('US');
  await expect(page.getByText('Bank code', { exact: true })).toBeVisible();
});
