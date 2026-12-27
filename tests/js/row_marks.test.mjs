import assert from 'node:assert/strict';
import { test } from 'node:test';
import { PART, inParts, toggled } from '../../packages/hive-core/assets/admin/shared/workspace/rowMarksState.js';

test('a tick adds a row, a second one takes it away', () => {
  assert.deepEqual(toggled(['a'], 'b'), ['a', 'b']);
  assert.deepEqual(toggled(['a', 'b'], 'a'), ['b']);
});

test('a long choice goes to the server in parts, one after the other', async () => {
  const sent = [];
  const ids = Array.from({ length: PART + 5 }, (_, index) => String(index));
  const result = await inParts(ids, async (part) => {
    sent.push(part.length);

    return { done: part.length - 1, refused: 1, message: `part ${sent.length}` };
  });

  assert.deepEqual(sent, [PART, 5]);
  assert.deepEqual(result, { done: PART + 3, refused: 2, message: 'part 2' });
});

test('a part that fails stops the rest', async () => {
  let calls = 0;
  await assert.rejects(inParts(Array.from({ length: PART * 2 }, (_, index) => String(index)), async () => {
    calls += 1;
    throw new Error('refused');
  }));
  assert.equal(calls, 1);
});
