import { expect, test } from '@playwright/test';
import { createForm, expectAccessible, fetchForm, logInToAdmin } from './support.mjs';

test('an editor adds a field in the admin builder and saves it', async ({ page }) => {
  await logInToAdmin(page);
  const id = await createForm(page, 'Browser smoke builder', [['About you', 'Full name']]);

  await page.goto(`/admin/#/forms/${id}/steps`);
  await page.getByRole('button', { name: 'Add field' }).click();
  await page.getByRole('group', { name: 'Add field' }).locator('li button').first().click();

  const saved = page.waitForResponse((response) => response.url().includes(`/admin/api/hive/forms/${id}`)
    && response.request().method() === 'PUT');
  await page.getByRole('button', { name: 'Save and publish' }).click();
  expect((await saved).ok()).toBeTruthy();

  const form = await fetchForm(page, id);
  expect(form.steps[0].fields).toHaveLength(2);
});

test('an editor keeps a change back, publishes it, and puts the first version back', async ({ page }) => {
  await logInToAdmin(page);
  const id = await createForm(page, 'Browser smoke versions', [['About you', 'Full name']]);
  const save = async (name) => {
    const saved = page.waitForResponse((response) => response.url().includes(`/admin/api/hive/forms/${id}`)
      && response.request().method() === 'PUT');
    await page.getByRole('button', { name, exact: true }).click();
    expect((await saved).ok()).toBeTruthy();
  };

  await page.goto(`/admin/#/forms/${id}/steps`);
  await page.getByRole('button', { name: 'Add field' }).click();
  await page.getByRole('group', { name: 'Add field' }).locator('li button').first().click();
  await save('Save, not live yet');
  await expect(page.getByText('Visitors still see the previous version.')).toBeVisible();
  expect((await fetchForm(page, id)).changesWaiting).toBe(true);

  await save('Publish');
  await expect(page.getByText('Visitors still see the previous version.')).toBeHidden();
  expect((await fetchForm(page, id)).changesWaiting).toBe(false);

  await page.getByRole('button', { name: 'Versions' }).click();
  const dialog = page.getByRole('dialog', { name: 'Earlier versions' });
  await expect(dialog.getByRole('listitem')).toHaveCount(2);
  await expect(dialog.getByRole('listitem').first()).toContainText('Live now');
  await expectAccessible(page, '[role="dialog"]', 'the versions of a form');
  await dialog.getByRole('button', { name: 'Put back version 1' }).click();
  await expect(dialog).toBeHidden();
  await save('Save and publish');
  expect((await fetchForm(page, id)).steps[0].fields).toHaveLength(1);
});

test('an editor fills in a form for somebody and is back at the submission', async ({ page, context }) => {
  await logInToAdmin(page);
  const id = await createForm(page, 'Browser smoke by phone', [['About you', 'Full name']]);

  await page.goto(`/admin/#/forms/${id}/submissions`);
  const [form] = await Promise.all([context.waitForEvent('page'), page.getByRole('button', { name: 'Fill in for somebody' }).click()]);
  await expect(form.getByText('For a customer.')).toBeVisible();
  await form.getByLabel('Full name').fill('Tess Telefoon');
  await form.locator('button[name$="[finish]"]').click();

  await form.waitForURL(/\/admin\/#\/forms\/.+submission=/);
  await expect(form.getByText(/Entered by .+, for the customer\./)).toBeVisible();
});
