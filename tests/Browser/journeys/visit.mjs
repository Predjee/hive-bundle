import { expect } from '@playwright/test';
import { WORDS } from './shop.mjs';

/** Every order gets a name of its own, so an earlier run is never taken for this one. */
export const familyOf = (email) => `Jansen ${email.split('@')[0]}`;

/** From the product to the thanks, as a visitor. `look` watches every page on the way. */
export async function order(page, { shop, locale, email, delivery, units = 1, look = null }) {
  const words = WORDS[locale];
  await page.goto(`/${locale}/products/${shop.slug}`);
  await look?.isWell('the product');
  await page.locator('input[type=number]').first().fill(String(units));
  await page.getByRole('button', { name: words.addToCart }).first().click();
  await expect(page.getByRole('status').or(page.locator('[role=alert]')).first()).toBeAttached();
  await page.waitForTimeout(500);
  await page.goto(`/_hive/${locale}/cart`);
  await look?.isWell('the cart');
  await page.getByRole('button', { name: words.checkout }).first().click();
  await expect(page.getByLabel(words.firstName).first()).toBeVisible();
  await look?.isWell('the checkout');
  await page.getByLabel(words.firstName).first().fill('Emma');
  await page.getByLabel(words.lastName).first().fill(familyOf(email));
  await page.getByLabel(words.email).first().fill(email);
  await page.getByLabel(words.street).first().fill('Prinsengracht 201');
  await page.getByLabel(words.postalCode).first().fill('1016 HB');
  await page.getByLabel(words.city).first().fill('Amsterdam');
  await page.getByRole('button', { name: words.next, exact: true }).click();
  await expect(page.getByRole('button', { name: words.orderAndPay })).toBeVisible();
  await page.getByText(delivery).first().click();
  await page.getByLabel(words.agree).first().check({ force: true });
  await look?.isWell('the order');
  await page.getByRole('button', { name: words.orderAndPay }).click();
  await page.getByRole('button', { name: 'Paid' }).click();
  await expect(page.getByText(words.received).first()).toBeVisible();
  await look?.isWell('the thanks');
}
