import assert from 'node:assert/strict';
import { test } from 'node:test';
import { inOrder, noteEndpoint, toneOf, whoOptions } from '../../packages/hive-core/assets/admin/crm/noteState.js';

test('what is still to do is on top, the earliest day first', () => {
  const notes = [
    { id: 'new', when: null },
    { id: 'later', when: 'later', dueOn: '2028-03-01' },
    { id: 'late', when: 'late', dueOn: '2028-01-01' },
    { id: 'old', when: null, dueOn: '2027-01-01', done: true },
  ];

  assert.deepEqual(inOrder(notes).map((note) => note.id), ['late', 'later', 'new', 'old']);
});

test('only what is to do has an urgency', () => {
  assert.equal(toneOf({ when: 'late' }), 'danger');
  assert.equal(toneOf({ when: null }), null);
  assert.equal(noteEndpoint('a/b'), '/admin/api/hive/contact-notes/a%2Fb');
});

test('anybody comes first, then who asks, then the others', () => {
  const editors = [{ id: 8, name: 'Carl', me: false }, { id: 7, name: 'Erin', me: true }];

  assert.deepEqual(whoOptions(editors, 'Anybody', 'me'), [{ value: 0, label: 'Anybody' }, { value: 7, label: 'Erin (me)' }, { value: 8, label: 'Carl' }]);
});
