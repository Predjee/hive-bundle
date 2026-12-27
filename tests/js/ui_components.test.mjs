import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    buttonClasses, classNames, colorIndexOf, countText, focusAfterRemoval, initialsOf, isOutside, menuFocusIndex, viewMenuLabel,
} from '../../packages/hive-core/assets/admin/shared/ui/components.js';
import { ICONS } from '../../packages/hive-core/assets/admin/shared/ui/icons.js';
import { keyOfValue, selectEntries, valueOfKey } from '../../packages/hive-core/assets/admin/shared/ui/selectOptions.js';

test('a button is a secondary pill unless told otherwise', () => {
    assert.deepEqual(buttonClasses(), ['button', 'secondary']);
    assert.deepEqual(buttonClasses({ variant: 'primary', small: true, iconOnly: true }), ['button', 'primary', 'small', 'icon']);
    assert.deepEqual(buttonClasses({ variant: 'primary', loading: true }), ['button', 'primary', 'loading']);
    assert.throws(() => buttonClasses({ variant: 'danger' }), /Unknown button variant "danger"/);
});

test('class names leave out what is not set', () => {
    assert.equal(classNames('card', false, null, undefined, '', 'wide'), 'card wide');
    assert.equal(classNames(), '');
});

test('a count bubble shows whole numbers and caps large ones', () => {
    assert.equal(countText(0), '0');
    assert.equal(countText(42), '42');
    assert.equal(countText(1000), '999+');
    assert.equal(countText(undefined), null);
    assert.equal(countText(-1), null);
    assert.equal(countText(2.5), null);
});

test('initials take the first and the last word', () => {
    assert.equal(initialsOf('Jan de Vries'), 'JV');
    assert.equal(initialsOf('  anna  '), 'A');
    assert.equal(initialsOf('jan@example.com'), 'J');
    assert.equal(initialsOf('Émile Zola'), 'ÉZ');
    assert.equal(initialsOf(''), '?');
    assert.equal(initialsOf(null), '?');
});

test('a person keeps the same avatar colour', () => {
    const index = colorIndexOf('jan@example.com', 5);

    assert.equal(colorIndexOf(' JAN@example.com ', 5), index);
    assert.ok(index >= 0 && index < 5);
    assert.ok(new Set(['Anna', 'Bram', 'Cor', 'Dirk', 'Eva', 'Fleur'].map((name) => colorIndexOf(name, 5))).size > 1);
});

test('after removing a filter the next one takes focus, or the new last one', () => {
    assert.equal(focusAfterRemoval(0, 2), 0);
    assert.equal(focusAfterRemoval(2, 2), 1);
    assert.equal(focusAfterRemoval(0, 0), null);
});

test('a press inside the popover or on its button keeps it open', () => {
    const node = (children) => ({ contains: (target) => target === node || children.includes(target) });
    const inside = {};
    const panel = node([inside]);
    const trigger = node([]);

    assert.equal(isOutside(inside, [panel, trigger]), false);
    assert.equal(isOutside({}, [panel, trigger]), true);
    assert.equal(isOutside({}, [null, trigger]), true);
});

test('arrows move through a menu and wrap, Home and End jump to its ends', () => {
    assert.equal(menuFocusIndex('ArrowDown', -1, 3), 0);
    assert.equal(menuFocusIndex('ArrowUp', -1, 3), 2);
    assert.equal(menuFocusIndex('ArrowDown', 2, 3), 0);
    assert.equal(menuFocusIndex('ArrowUp', 0, 3), 2);
    assert.equal(menuFocusIndex('Home', 2, 3), 0);
    assert.equal(menuFocusIndex('End', 0, 3), 2);
    assert.equal(menuFocusIndex('Enter', 0, 3), null);
    assert.equal(menuFocusIndex('ArrowDown', -1, 0), null);
});

test('every icon is drawn from known shapes', () => {
    const shapes = Object.values(ICONS).flat().map(([tag]) => tag);

    assert.deepEqual([...new Set(shapes)].sort(), ['circle', 'path', 'rect']);
});

test('a select keeps the type of its values and shows the placeholder without a match', () => {
    const { entries, sections } = selectEntries([
        { value: 12, label: '100%' },
        { label: 'Step 1', options: [{ value: true, label: 'Yes' }, { value: 'b', label: 'B', disabled: true }] },
    ]);

    assert.deepEqual(entries.map((entry) => entry.key), ['0', '1', '2']);
    assert.equal(sections[1].options[0].key, '1');
    assert.equal(keyOfValue(entries, 12), '0');
    assert.equal(keyOfValue(entries, '12'), '0');
    assert.equal(keyOfValue(entries, true), '1');
    assert.equal(keyOfValue(entries, 'missing'), '');
    assert.equal(keyOfValue(entries, null), '');
    assert.equal(valueOfKey(entries, '1'), true);
    assert.equal(valueOfKey(entries, ''), undefined);
});

test('the view menu button names the active view with its count', () => {
    assert.equal(viewMenuLabel('Show', { label: 'To do', count: 4 }), 'Show: To do · 4');
    assert.equal(viewMenuLabel('Show', { label: 'All', count: 1200 }), 'Show: All · 999+');
    assert.equal(viewMenuLabel('Show', { label: 'Archive' }), 'Show: Archive');
    assert.equal(viewMenuLabel('Show', undefined), 'Show');
});

test('a creatable choice offers what matches, then a new one when no option has that name', async () => {
    const { chosenOf, itemsFor, labelOf, withChosen, withoutChosen } = await import('../../packages/hive-core/assets/admin/shared/ui/creatableChoiceState.js');
    const options = [{ value: 'r', label: 'Red' }, { value: 'b', label: 'Blue' }, { value: 'rb', label: 'Red brown' }];

    assert.deepEqual(itemsFor(options, [], 'red', true).map((item) => item.option?.value ?? `new:${item.text}`), ['r', 'rb']);
    assert.deepEqual(itemsFor(options, ['r'], 're', true).map((item) => item.option?.value ?? `new:${item.text}`), ['rb', 'new:re']);
    assert.deepEqual(itemsFor(options, [], ' Mint ', true).map((item) => item.option?.value ?? `new:${item.text}`), ['new:Mint']);
    assert.deepEqual(itemsFor(options, [], 'mint', false), [], 'Without the right, nothing is offered to create.');
    assert.deepEqual(chosenOf(null), []);
    assert.deepEqual(chosenOf(['a', '']), ['a']);
    assert.deepEqual(chosenOf({ length: 1, 0: 'a' }), ['a'], 'A MobX 4 array fails Array.isArray but is still a list.');
    assert.deepEqual(withChosen(['r'], 'b', true), ['r', 'b']);
    assert.equal(withChosen('r', 'b', false), 'b');
    assert.deepEqual(withoutChosen(['r', 'b'], 'r', true), ['b']);
    assert.equal(withoutChosen('r', 'r', false), null);
    assert.equal(labelOf(options, 'gone'), 'gone');
});
