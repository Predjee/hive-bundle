import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import {
    avatarColors, color, controlHeight, fontSize, radius, space, textOn,
} from '../../assets/admin/shared/ui/tokens.js';

const AA = 4.5;

const resolve = (name) => color[name] ?? name;

const luminance = (hex) => {
    const value = hex.replace('#', '');
    const channels = [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16) / 255)
        .map((channel) => (channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4));

    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
};

const contrast = (foreground, background) => {
    const [light, dark] = [luminance(foreground), luminance(background)].sort((a, b) => b - a);

    return (light + 0.05) / (dark + 0.05);
};

test('every allowed text and background pair reaches WCAG 2.2 AA', () => {
    const failing = Object.entries(textOn).flatMap(([text, backgrounds]) => backgrounds
        .map((background) => [text, background, contrast(resolve(text), resolve(background))])
        .filter(([, , ratio]) => ratio < AA)
        .map(([foreground, background, ratio]) => `${foreground} on ${background}: ${ratio.toFixed(2)}`));

    assert.deepEqual(failing, []);
});

test('the amber accent is never a text colour', () => {
    assert.equal(Object.hasOwn(textOn, 'accent'), false);
    assert.ok(Object.values(textOn).flat().includes('accent'), 'amber is a ground for ink');
});

test('pairs name existing colours', () => {
    const names = [...Object.keys(textOn), ...Object.values(textOn).flat()];

    assert.deepEqual(names.filter((name) => !Object.hasOwn(color, name) && !avatarColors.includes(name)), []);
});

// The styles read tokens.scss, the few runtime values tokens.js: both must name the same values.
test('the SCSS tokens hold the same values as tokens.js', () => {
    const scss = Object.fromEntries([...readFileSync(new URL('../../assets/admin/shared/ui/tokens.scss', import.meta.url), 'utf8')
        .matchAll(/^\$([\w-]+):\s*([^;]+);/gm)].map(([, name, value]) => [name, value.trim()]));
    const kebab = (name) => name.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`);
    const expected = {
        ...Object.fromEntries(Object.entries(color).map(([name, value]) => [`color-${kebab(name)}`, value])),
        ...Object.fromEntries(avatarColors.map((value, index) => [`avatar-${index}`, value])),
        ...Object.fromEntries(Object.entries(fontSize).map(([name, value]) => [`font-size-${name}`, `${value}px`])),
        ...Object.fromEntries(Object.entries(space).map(([name, value]) => [`space-${name}`, `${value}px`])),
        ...Object.fromEntries(Object.entries(radius).map(([name, value]) => [`radius-${name}`, `${value}px`])),
        ...Object.fromEntries(Object.entries(controlHeight).map(([name, value]) => [`control-height-${name}`, `${value}px`])),
    };

    assert.deepEqual(Object.fromEntries(Object.keys(expected).map((name) => [name, scss[name]])), expected);
});
