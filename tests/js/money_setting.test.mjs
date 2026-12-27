import assert from 'node:assert/strict';
import { test } from 'node:test';
import { currencyPath, moneyFormat, storedAmount } from '../../packages/hive-core/assets/admin/form/builder/moneyFormat.js';


test('a settings screen takes the currency from the field it names and the locale of the admin', () => {
  const options = { currency_field: { name: 'currency_field', value: 'currency' } };

  assert.equal(currencyPath(options), '/currency');
  assert.deepEqual(moneyFormat(options, 'GBP', 'nl'), { currency: 'GBP', locale: 'nl' });
});

test('the builder passes its own currency and locale', () => {
  const options = { currency: { name: 'currency', value: 'EUR' }, locale: { name: 'locale', value: 'de' } };

  assert.deepEqual(moneyFormat(options, 'GBP', 'nl'), { currency: 'EUR', locale: 'de' });
});

test('without a currency the amount is shown without a sign', () => {
  assert.equal(currencyPath({}), null);
  assert.deepEqual(moneyFormat({}, undefined, ''), { currency: undefined, locale: undefined });
  assert.deepEqual(moneyFormat({ currency_field: { name: 'currency_field', value: 'missing' } }, undefined, 'en'), { currency: undefined, locale: 'en' });
});

test('an emptied amount is stored as null, so saving clears it', () => {
  assert.equal(storedAmount(undefined), null);
  assert.equal(storedAmount(12.5), 12.5);
  assert.equal(storedAmount(0), 0);
});
