import assert from 'node:assert/strict';
import { test } from 'node:test';
import { readJson, RequestError } from '../../packages/hive-core/assets/admin/shared/request.js';

const answer = (status, body) => new Response(body === undefined ? 'not json' : JSON.stringify(body), { status });

test('an accepted answer reads as its JSON', async () => {
  assert.deepEqual(await readJson(answer(200, { id: 'a' })), { id: 'a' });
});

test('a refused answer carries the server message, its status and its whole answer', async () => {
  const error = await readJson(answer(422, { message: 'Choose a size.', errors: [{ property: 'size' }] })).catch((failure) => failure);

  assert.ok(error instanceof RequestError);
  assert.equal(error.message, 'Choose a size.');
  assert.equal(error.status, 422);
  assert.deepEqual(error.data.errors, [{ property: 'size' }]);
});

test('without a message the error says nothing technical, so the screen shows its own text', async () => {
  const error = await readJson(answer(500)).catch((failure) => failure);

  assert.equal(error.message, '');
  assert.equal(error.status, 500);
});
