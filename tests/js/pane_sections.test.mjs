import assert from 'node:assert/strict';
import { test } from 'node:test';
import { answerRows, isAddress, isColor, renderableSections, sectionTypes } from '../../assets/admin/submission/sections/sectionRules.js';

test('the pane knows the section types of the detail response', () => {
  assert.deepEqual(sectionTypes().sort(), ['answers', 'documents', 'goods', 'history', 'money', 'notice']);
});

test('unknown section types are skipped, not rendered as raw data', () => {
  const sections = [
    { type: 'notice', tone: 'pending', text: 'Started paying, not finished.' },
    { type: 'spreadsheet', rows: [['<b>raw</b>']] },
    { type: 'history', events: [] },
  ];

  assert.deepEqual(renderableSections(sections).map(({ section }) => section.type), ['notice', 'history']);
});

test('a known type with content of the wrong shape is skipped as well', () => {
  const sections = [
    { type: 'notice', tone: 'loud', text: 'Unknown tone' },
    { type: 'notice', tone: 'info', text: { html: '<i>x</i>' } },
    { type: 'money', lines: 'all of them', total: '€10.00' },
    { type: 'answers', steps: [] },
    null,
    'history',
  ];

  assert.deepEqual(renderableSections(sections).map(({ section }) => section.type), ['answers']);
});

test('keys stay stable and unique per position', () => {
  const keys = renderableSections([
    { type: 'notice', tone: 'info', text: 'a' },
    { type: 'notice', tone: 'problem', text: 'b' },
  ]).map(({ key }) => key);

  assert.deepEqual(keys, ['notice-0', 'notice-1']);
});

test('a section keeps its key when a notice comes in above it', () => {
  const money = { type: 'money', lines: [], total: '€10.00', actions: [{ key: 'refund' }] };
  const keyOfMoney = (sections) => renderableSections(sections).find(({ section }) => section === money).key;

  assert.equal(keyOfMoney([money]), keyOfMoney([{ type: 'notice', tone: 'info', text: 'Sent.' }, money]));
});

test('a response without sections renders nothing', () => {
  assert.deepEqual(renderableSections(undefined), []);
});

test('documents need a text label for every item', () => {
  const sections = [
    { type: 'documents', items: [{ label: 'Invoice 2027-00001', href: '/admin/api/hive/invoices/1' }] },
    { type: 'documents', items: [{ label: { html: '<b>x</b>' } }] },
  ];

  assert.equal(renderableSections(sections).length, 1);
});

test('a repeatable group answer is shown per entry only when every field is a label and a value', () => {
  const rows = [[{ label: 'First name', value: 'Jan' }], [{ label: 'First name', value: 'Piet' }, { label: 'Distance', value: '5 km' }]];

  assert.deepEqual(answerRows({ label: 'Participants', value: '2', rows }), rows);
  assert.deepEqual(answerRows({ label: 'Participants', value: '–', rows: [] }), []);
  assert.equal(answerRows({ label: 'E-mail', value: 'a@b.test' }), null);
  assert.equal(answerRows({ label: 'Participants', value: '1', rows: [[{ label: 'Note', value: { html: '<b>x</b>' } }]] }), null);
  assert.equal(answerRows({ label: 'Participants', value: '1', rows: 'Jan' }), null);
});

test('goods without a whole number of them are left out rather than guessed', () => {
  const goods = { type: 'goods', items: [{ quantity: 2, label: 'Classic tee', number: 'TS-1' }] };
  assert.equal(renderableSections([goods]).length, 1);
  assert.equal(renderableSections([{ type: 'goods', items: [{ label: 'Classic tee' }] }]).length, 0);
});

test('a colour and a web address are recognised only when they are the whole answer', () => {
  assert.equal(isColor('#c77700'), true);
  assert.equal(isColor('#c77700;x'), false);
  assert.equal(isAddress('https://www.example.com/a'), true);
  assert.equal(isAddress('see https://www.example.com'), false);
  assert.equal(isAddress('javascript:alert(1)'), false);
});
