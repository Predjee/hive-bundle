import assert from 'node:assert/strict';
import { test } from 'node:test';
import { moneyFormat, storedAmount } from '../../assets/admin/form/builder/moneyFormat.js';

const values = { '/currency': 'GBP' };
const valueAt = (path) => values[path];

test('a settings screen takes the currency from the field it names and the locale of the admin', () => {
  assert.deepEqual(moneyFormat({ currency_field: { name: 'currency_field', value: 'currency' } }, valueAt, 'nl'), { currency: 'GBP', locale: 'nl' });
});

test('the builder passes its own currency and locale', () => {
  const options = { currency: { name: 'currency', value: 'EUR' }, locale: { name: 'locale', value: 'de' } };

  assert.deepEqual(moneyFormat(options, valueAt, 'nl'), { currency: 'EUR', locale: 'de' });
});

test('without a currency the amount is shown without a sign', () => {
  assert.deepEqual(moneyFormat({}, valueAt, ''), { currency: undefined, locale: undefined });
  assert.deepEqual(moneyFormat({ currency_field: { name: 'currency_field', value: 'missing' } }, valueAt, 'en'), { currency: undefined, locale: 'en' });
});

test('an emptied amount is stored as null, so saving clears it', () => {
  assert.equal(storedAmount(undefined), null);
  assert.equal(storedAmount(12.5), 12.5);
  assert.equal(storedAmount(0), 0);
});
