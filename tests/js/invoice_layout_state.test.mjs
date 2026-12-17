import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
  LOGO_KEEP, accentColorProblem, addBlock, canRemove, changeSetting, contrastAgainstWhite, isChanged, missingRequiredBlocks,
  moveBlock, moveWithinZone, paletteBlocks, placementViolation, previewChoices, removeBlock, textIn, violationsByPath, withText,
} from '../../assets/admin/invoicing/layout/invoiceLayoutState.js';

const catalog = {
  blocks: [
    { key: 'hive.logo', zones: ['header_left', 'header_right'], required: false, settings: [{ name: 'size', type: 'choice', default: 'medium' }] },
    { key: 'hive.seller', zones: ['header_left', 'header_right', 'footer'], required: true, settings: [] },
    { key: 'hive.lines', zones: ['body'], required: true, settings: [] },
    { key: 'hive.free_text', zones: ['notes', 'footer'], required: false, settings: [{ name: 'text', type: 'long_text', default: null }] },
  ],
};

const definition = Object.freeze({
  bodyMode: 'every_line',
  style: { accentColor: '#B45309', font: 'sans', footerText: {} },
  zones: {
    header_right: [{ block: 'hive.seller', settings: {} }],
    body: [{ block: 'hive.lines', settings: {} }],
  },
});

test('the palette offers only blocks that are not on the page, required ones first', () => {
  assert.deepEqual(paletteBlocks(catalog, definition).map((block) => block.key), ['hive.logo', 'hive.free_text']);
  const withoutLines = { ...definition, zones: { header_right: definition.zones.header_right } };
  assert.deepEqual(paletteBlocks(catalog, withoutLines).map((block) => block.key), ['hive.lines', 'hive.logo', 'hive.free_text']);
  assert.deepEqual(missingRequiredBlocks(catalog, withoutLines).map((block) => block.key), ['hive.lines']);
});

test('a block is added to an allowed zone with its default settings, never twice and never elsewhere', () => {
  const added = addBlock(catalog, definition, 'hive.logo', 'header_left');
  assert.deepEqual(added.at, { zone: 'header_left', index: 0 });
  assert.deepEqual(added.definition.zones.header_left, [{ block: 'hive.logo', settings: { size: 'medium' } }]);
  assert.equal(definition.zones.header_left, undefined, 'The definition it got stays as it was.');

  assert.equal(addBlock(catalog, definition, 'hive.logo', 'body').at, null);
  assert.equal(addBlock(catalog, added.definition, 'hive.logo', 'header_right').at, null);
  assert.equal(addBlock(catalog, definition, 'app.unknown', 'body').at, null);
});

test('a block moves to another allowed zone and the zone it leaves empty disappears', () => {
  const moved = moveBlock(catalog, definition, { zone: 'header_right', index: 0 }, { zone: 'footer', index: 0 });
  assert.deepEqual(moved.at, { zone: 'footer', index: 0 });
  assert.deepEqual(Object.keys(moved.definition.zones), ['body', 'footer']);

  const refused = moveBlock(catalog, definition, { zone: 'body', index: 0 }, { zone: 'footer', index: 0 });
  assert.equal(refused.at, null);
  assert.equal(refused.definition, definition);
});

test('within a zone a block moves one place up or down and stays at the edge', () => {
  let state = addBlock(catalog, definition, 'hive.logo', 'header_right');
  assert.deepEqual(state.definition.zones.header_right.map((placement) => placement.block), ['hive.seller', 'hive.logo']);

  state = moveWithinZone(catalog, state.definition, state.at, -1);
  assert.deepEqual(state.at, { zone: 'header_right', index: 0 });
  assert.deepEqual(state.definition.zones.header_right.map((placement) => placement.block), ['hive.logo', 'hive.seller']);

  const edge = moveWithinZone(catalog, state.definition, state.at, -1);
  assert.equal(edge.definition, state.definition);
});

test('a required block is never removed; an optional or no longer installed one is', () => {
  assert.equal(removeBlock(catalog, definition, { zone: 'body', index: 0 }), definition);
  assert.equal(canRemove(catalog, { block: 'hive.lines' }), false);
  assert.equal(canRemove(catalog, { block: 'app.removed' }), true);

  const { definition: withLogo } = addBlock(catalog, definition, 'hive.logo', 'header_left');
  assert.equal(removeBlock(catalog, withLogo, { zone: 'header_left', index: 0 }).zones.header_left, undefined);
});

test('a setting changes on the selected block only', () => {
  const { definition: withLogo, at } = addBlock(catalog, definition, 'hive.logo', 'header_left');
  const changed = changeSetting(withLogo, at, 'size', 'large');

  assert.deepEqual(changed.zones.header_left[0].settings, { size: 'large' });
  assert.deepEqual(withLogo.zones.header_left[0].settings, { size: 'medium' });
});

test('texts are kept per language and a plain text belongs to the default language', () => {
  assert.equal(textIn('Thanks', 'en', 'en'), 'Thanks');
  assert.equal(textIn('Thanks', 'nl', 'en'), '');
  assert.deepEqual(withText('Thanks', 'nl', 'en', 'Bedankt'), { en: 'Thanks', nl: 'Bedankt' });
  assert.deepEqual(withText(undefined, 'en', 'en', 'Thanks'), { en: 'Thanks' });
});

test('the accent colour must read on white like the server demands', () => {
  assert.ok(contrastAgainstWhite('#000000') > 20);
  assert.equal(accentColorProblem('#B45309'), null);
  assert.equal(accentColorProblem('#1D4ED8'), null);
  assert.equal(accentColorProblem('#F5A524'), 'too_light');
  assert.equal(accentColorProblem('#FFE680'), 'too_light');
  assert.equal(accentColorProblem('B45309'), 'format');
  assert.equal(accentColorProblem('#B4530'), 'format');
});

test('the server reasons are found by their place', () => {
  const violations = violationsByPath([
    { path: 'zones.body.0.settings.size', message: 'Not allowed' },
    { path: 'style.accentColor', message: 'Too light' },
  ]);

  assert.equal(violations['style.accentColor'], 'Too light');
  assert.equal(placementViolation(violations, { zone: 'body', index: 0 }), 'Not allowed');
  assert.equal(placementViolation(violations, { zone: 'body', index: 1 }), null);
});

test('a layout counts as changed when the definition or the logo changes', () => {
  assert.equal(isChanged(definition, { ...definition }, LOGO_KEEP), false);
  assert.equal(isChanged(definition, { ...definition, bodyMode: 'grouped' }, LOGO_KEEP), true);
  assert.equal(isChanged(definition, definition, null), true);
});

test('the latest invoice is offered once one is issued, and says why it is off before that', () => {
  assert.deepEqual(previewChoices(false), [
    { source: 'sample', labelKey: 'preview_sample', disabled: false },
    { source: 'latest', labelKey: 'preview_latest_unavailable', disabled: true },
  ]);
  assert.deepEqual(previewChoices(true)[1], { source: 'latest', labelKey: 'preview_latest', disabled: false });
});
