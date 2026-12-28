import assert from 'node:assert/strict';
import { test } from 'node:test';
import { badgeOf, statusKinds, UNKNOWN_LABEL } from '../../assets/admin/shared/ui/statusBadges.js';
import { translationKeys } from './support/translationKeys.mjs';

const TONES = ['neutral', 'warning', 'success', 'danger'];

test('the states of today and the coming money screens all have a badge', () => {
  assert.deepEqual(statusKinds(), {
    payment: ['open', 'pending', 'completed', 'cancelled', 'failed', 'expired', 'refunded', 'charged_back'],
    order: ['placed', 'paid', 'cancelled', 'partially_refunded', 'refunded', 'charged_back'],
    delivery: ['send_open', 'send_partly', 'send_sent', 'pick_up_open', 'pick_up_ready', 'pick_up_picked_up', 'withdrawn', 'not_passed_on'],
    invoice: ['issued', 'credited', 'partly_credited', 'open', 'overdue', 'paid'],
    discount: ['usable', 'scheduled', 'ended', 'off'],
    refund: ['pending', 'completed', 'failed'],
  });
});

test('every state has a tone and a label in English and Dutch', () => {
  const english = translationKeys('admin', 'en');
  const dutch = translationKeys('admin', 'nl');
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
