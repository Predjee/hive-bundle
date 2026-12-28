import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';
import { logInToAdmin } from './support.mjs';

// One step with a question that follows an answer and may stay empty, and a group with rows.
async function createRegistration(page) {
  const step = randomUUID();
  const response = await page.request.post('/admin/api/hive/forms', {
    data: {
      title: 'Browser smoke registration',
      status: 'online',
      steps: [{
        id: step,
        type: 'step',
        title: 'Who comes',
        fields: [
          { type: 'text', name: 'team', label: 'Team', required: false },
          {
            type: 'text',
            name: 'wishes',
            label: 'Wishes of your team',
            required: false,
            conditions: { match: 'all', rules: [{ field: { step, name: 'team' }, operator: 'is_filled', value: null }] },
          },
          {
            type: 'repeatable_group',
            name: 'people',
            label: 'People',
            addLabel: 'Add a person',
            removeLabel: 'Remove',
            rowFields: [{ type: 'text', name: 'name', label: 'Name', required: true }],
          },
        ],
      }],
    },
  });
  expect(response.status(), await response.text()).toBe(201);

  return (await response.json()).id;
}

for (const javaScriptEnabled of [false, true]) {
  test(`a visitor registers two people ${javaScriptEnabled ? 'with' : 'without'} JavaScript`, async ({ browser, page, baseURL }) => {
    await logInToAdmin(page);
    const id = await createRegistration(page);

    const context = await browser.newContext({ baseURL, javaScriptEnabled, reducedMotion: 'reduce' });
    const visitor = await context.newPage();
    const names = visitor.getByLabel('Name', { exact: false });
    await visitor.goto(`/_hive/form/${id}`);

    // It follows the answer as soon as something can follow it.
    await expect(visitor.getByLabel('Wishes of your team')).toBeVisible({ visible: !javaScriptEnabled });
    await visitor.getByLabel('Team', { exact: true }).fill('Harbour');
    await visitor.getByLabel('Team', { exact: true }).blur();
    await visitor.getByLabel('Wishes of your team').fill('By the window');

    await names.first().fill('Ada');
    await visitor.getByRole('button', { name: 'Add a person' }).click();
    await expect(names).toHaveCount(2);
    await expect(names.first()).toHaveValue('Ada');
    await names.nth(1).fill('Grace');
    await visitor.getByRole('button', { name: 'Add a person' }).click();
    await expect(names).toHaveCount(3);
    await visitor.getByRole('button', { name: 'Remove' }).nth(2).click();
    await expect(names).toHaveCount(2);
    await expect(names.nth(1)).toHaveValue('Grace');
    await expect(visitor.getByLabel('Wishes of your team')).toHaveValue('By the window');

    await visitor.getByRole('button', { name: 'Submit' }).click();
    await expect(visitor.getByText('Thank you')).toBeVisible();
    await context.close();
  });
}
