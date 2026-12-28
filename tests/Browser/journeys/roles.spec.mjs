import { randomBytes } from 'node:crypto';
import { expect, test } from '@playwright/test';
import { logInToAdmin } from '../support.mjs';
import { openShop } from './shop.mjs';

// Colleagues with fewer rights than the administrator who tests everything: each finds their own work and nothing they cannot do.

const run = randomBytes(3).toString('hex');
const VIEW = { view: true };
const ALL = { view: true, add: true, edit: true, delete: true, live: true };
const PASSWORD = `Colleague-${run}-9`;

const ROLES = {
  seller: { 'yiggle.hive.submissions': ALL, 'yiggle.hive.invoices': VIEW },
  reader: { 'yiggle.hive.forms': VIEW, 'yiggle.hive.submissions': VIEW, 'yiggle.hive.catalog.products': VIEW, 'yiggle.hive.shop_settings': VIEW, 'sulu.media.collections': VIEW },
};

let admin;
let shop;
const made = [];

async function send(method, path, data = undefined) {
  const response = await admin.request.fetch(`/admin/api${path}`, { method, data });
  expect(response.ok(), `${method} ${path}: ${response.status()} ${(await response.text()).slice(0, 400)}`).toBeTruthy();

  return response.status() === 204 ? null : response.json();
}

/** A role, a contact and a user of it. */
async function hire(name, rights) {
  const none = { view: false, add: false, edit: false, delete: false, archive: false, live: false, security: false };
  const role = await send('POST', '/roles', { name: `${name} ${run}`, key: `${name}_${run}`, system: 'Sulu', permissions: Object.entries(rights).map(([context, permissions]) => ({ context, module: 'hive', permissions: { ...none, ...permissions } })) });
  made.unshift(`/roles/${role.id}`);
  const contact = await send('POST', '/contacts', { firstName: name, lastName: run, formOfAddress: 0, contactDetails: {} });
  made.unshift(`/contacts/${contact.id}`);
  const user = await send('POST', `/users?contactId=${contact.id}`, { username: `${name}-${run}`, password: PASSWORD, email: `${name}-${run}@example.com`, locale: 'en', enabled: true, locked: false, contact: { id: contact.id }, userRoles: [{ role: { id: role.id }, locales: ['en'] }] });
  made.unshift(`/users/${user.id}`);
}

test.beforeAll(async ({ browser }) => {
  admin = await (await browser.newContext()).newPage();
  await logInToAdmin(admin);
  shop = await openShop(admin.request, run);
  for (const [name, rights] of Object.entries(ROLES)) {
    await hire(name, rights);
  }
});

test.afterAll(async () => {
  for (const path of made) {
    await admin.request.delete(`/admin/api${path}`);
  }
  await shop?.close();
  await admin?.context().close();
});

async function logInAs(page, name) {
  const response = await page.request.post('/admin/login', { data: { username: `${name}-${run}`, password: PASSWORD } });
  expect(response.ok(), await response.text()).toBeTruthy();
}

test('who sends orders sees the orders, without a right on forms', async ({ page }) => {
  await logInAs(page, 'seller');
  await page.goto('/admin/#/shop/orders');
  await expect(page.getByPlaceholder(/name, email/i)).toBeVisible();
});

test('who may only look at the checkout and a product cannot change them', async ({ page }) => {
  await logInAs(page, 'reader');
  const forms = await (await page.request.get('/admin/api/hive/forms?kind=checkout&limit=1')).json();
  await page.goto(`/admin/#/checkout/${Object.values(forms._embedded)[0][0].id}/steps`);
  await expect(page.getByRole('tabpanel')).toBeVisible();
  await expect(page.getByRole('button', { name: /add step/i })).toHaveCount(0);
  await expect(page.locator('#hive-builder-step-title')).toBeDisabled();

  const products = await (await page.request.get('/admin/api/hive/catalog/products?locale=en&limit=1')).json();
  await page.goto(`/admin/#/catalog/products/en/${Object.values(products._embedded)[0][0].id}/details`);
  await expect(page.locator('input[id$="sku"]').first()).toBeDisabled();
});
