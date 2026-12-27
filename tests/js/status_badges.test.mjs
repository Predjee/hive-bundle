import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { badgeOf, statusKinds, UNKNOWN_LABEL } from '../../packages/hive-core/assets/admin/shared/ui/statusBadges.js';

const TONES = ['neutral', 'warning', 'success', 'danger'];

// Collects the dotted keys of a two-space indented YAML file: enough for the plain maps in translations/.
function keysOf(file) {
  const keys = new Set();
  const path = [];
  for (const line of readFileSync(new URL(`../../packages/hive-core/translations/${file}`, import.meta.url), 'utf8').split('\n')) {
    const match = /^( *)([\w-]+):(.*)$/.exec(line);
    if (!match) {
      continue;
    }
    const depth = match[1].length / 2;
    path.length = depth;
    path[depth] = match[2];
    if (match[3].trim() !== '') {
      keys.add(path.join('.'));
    }
  }

  return keys;
}

test('the states of today and the coming money screens all have a badge', () => {
  assert.deepEqual(statusKinds(), {
    payment: ['open', 'pending', 'completed', 'cancelled', 'failed', 'expired', 'refunded', 'charged_back'],
    order: ['placed', 'paid', 'cancelled', 'partially_refunded', 'refunded', 'charged_back'],
    delivery: ['send_open', 'send_sent', 'pick_up_open', 'pick_up_ready', 'pick_up_picked_up', 'withdrawn', 'not_passed_on'],
    invoice: ['issued', 'credited', 'open', 'overdue', 'paid'],
    discount: ['usable', 'scheduled', 'ended', 'off'],
    refund: ['pending', 'completed', 'failed'],
  });
});

test('every state has a tone and a label in English and Dutch', () => {
  const english = keysOf('admin.en.yaml');
  const dutch = keysOf('admin.nl.yaml');
  for (const [kind, states] of Object.entries(statusKinds())) {
    for (const status of states) {
      const { tone, labelKey } = badgeOf(kind, status);
      assert.ok(TONES.includes(tone), `${kind}.${status}`);
      assert.ok(english.has(labelKey), `${labelKey} in admin.en.yaml`);
      assert.ok(dutch.has(labelKey), `${labelKey} in admin.nl.yaml`);
    }
  }
  assert.ok(english.has(UNKNOWN_LABEL) && dutch.has(UNKNOWN_LABEL));
});

test('payment outcomes read at a glance', () => {
  assert.equal(badgeOf('payment', 'completed').tone, 'success');
  assert.equal(badgeOf('payment', 'failed').tone, 'danger');
  assert.equal(badgeOf('payment', 'pending').tone, 'warning');
});

test('an unknown state reads "Unknown" instead of its machine name', () => {
  assert.deepEqual(badgeOf('payment', 'chargeback'), { tone: 'neutral', labelKey: UNKNOWN_LABEL });
  assert.deepEqual(badgeOf('shipment', 'sent'), { tone: 'neutral', labelKey: UNKNOWN_LABEL });
  assert.deepEqual(badgeOf('payment', 'toString'), { tone: 'neutral', labelKey: UNKNOWN_LABEL });
  assert.deepEqual(badgeOf('payment', null), { tone: 'neutral', labelKey: UNKNOWN_LABEL });
});
