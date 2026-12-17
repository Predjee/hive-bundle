// The invoice layout editor's rules, free of React. Every function returns a new definition and leaves the one it got
// unchanged; a change the rules do not allow returns the definition it got. The server checks the same rules on save.

export const LOGO_KEEP = 'keep';

export const PREVIEW_SOURCES = ['sample', 'latest'];

/**
 * The preview menu's choices: the latest invoice only once one is issued, and its label says why it is off before
 * that. `labelKey` is under the editor's translations.
 */
export function previewChoices(hasInvoice) {
  return PREVIEW_SOURCES.map((source) => {
    const unavailable = source === 'latest' && !hasInvoice;

    return { source, labelKey: unavailable ? 'preview_latest_unavailable' : `preview_${source}`, disabled: unavailable };
  });
}

export const PANEL_TABS = ['look', 'blocks', 'selected'];

const MINIMUM_CONTRAST = 4.5;

const HEX = /^#[0-9a-fA-F]{6}$/;

export function blockOf(catalog, key) {
  return catalog.blocks.find((block) => block.key === key) ?? null;
}

export function placementsIn(definition, zone) {
  return definition.zones[zone] ?? [];
}

export function placementAt(definition, at) {
  return at ? placementsIn(definition, at.zone)[at.index] ?? null : null;
}

export function placedKeys(definition) {
  return Object.values(definition.zones).flat().map((placement) => placement.block);
}

/** The blocks that are not on the page yet, required ones first. */
export function paletteBlocks(catalog, definition) {
  const placed = new Set(placedKeys(definition));

  return catalog.blocks
    .filter((block) => !placed.has(block.key))
    .sort((a, b) => Number(b.required) - Number(a.required));
}

export function missingRequiredBlocks(catalog, definition) {
  const placed = new Set(placedKeys(definition));

  return catalog.blocks.filter((block) => block.required && !placed.has(block.key));
}

export function canGoIn(block, zone) {
  return Boolean(block) && block.zones.includes(zone);
}

function defaultSettings(block) {
  return Object.fromEntries(block.settings
    .filter((setting) => setting.default !== null && setting.default !== undefined)
    .map((setting) => [setting.name, setting.default]));
}

function withZones(definition, zones) {
  return { ...definition, zones: Object.fromEntries(Object.entries(zones).filter(([, placements]) => placements.length > 0)) };
}

/** Returns `{ definition, at }`: `at` is where the block landed, `null` when it may not go there. */
export function addBlock(catalog, definition, key, zone) {
  const block = blockOf(catalog, key);
  if (!canGoIn(block, zone) || placedKeys(definition).includes(key)) {
    return { definition, at: null };
  }
  const placements = [...placementsIn(definition, zone), { block: key, settings: defaultSettings(block) }];

  return { definition: withZones(definition, { ...definition.zones, [zone]: placements }), at: { zone, index: placements.length - 1 } };
}

/**
 * `to.index` is the place in the target zone after the block left its own; past the end puts it last. Returns
 * `{ definition, at }` like addBlock().
 */
export function moveBlock(catalog, definition, from, to) {
  const placement = placementAt(definition, from);
  if (!placement || !canGoIn(blockOf(catalog, placement.block), to.zone)) {
    return { definition, at: null };
  }

  const zones = { ...definition.zones, [from.zone]: placementsIn(definition, from.zone).filter((_, index) => index !== from.index) };
  const target = [...(zones[to.zone] ?? [])];
  const index = Math.max(0, Math.min(to.index, target.length));
  target.splice(index, 0, placement);
  zones[to.zone] = target;

  return { definition: withZones(definition, zones), at: { zone: to.zone, index } };
}

/** One place up or down within the zone; at the edge it stays. */
export function moveWithinZone(catalog, definition, at, step) {
  const index = at.index + step;
  if (index < 0 || index >= placementsIn(definition, at.zone).length) {
    return { definition, at };
  }

  return moveBlock(catalog, definition, at, { zone: at.zone, index });
}

/**
 * A required block never goes; a block no longer installed may, since it can only be kept, never added again.
 */
export function canRemove(catalog, placement) {
  return Boolean(placement) && !blockOf(catalog, placement.block)?.required;
}

export function removeBlock(catalog, definition, at) {
  if (!canRemove(catalog, placementAt(definition, at))) {
    return definition;
  }

  return withZones(definition, { ...definition.zones, [at.zone]: placementsIn(definition, at.zone).filter((_, index) => index !== at.index) });
}

export function changeSetting(definition, at, name, value) {
  const placement = placementAt(definition, at);
  if (!placement) {
    return definition;
  }
  const placements = [...placementsIn(definition, at.zone)];
  placements[at.index] = { ...placement, settings: { ...placement.settings, [name]: value } };

  return { ...definition, zones: { ...definition.zones, [at.zone]: placements } };
}

export function changeStyle(definition, name, value) {
  return { ...definition, style: { ...definition.style, [name]: value } };
}

export function changeBodyMode(definition, bodyMode) {
  return { ...definition, bodyMode };
}

/** A text setting holds one text per locale; an older plain text counts as the default locale's. */
export function textIn(value, locale, defaultLocale) {
  if (typeof value === 'string') {
    return locale === defaultLocale ? value : '';
  }

  return value?.[locale] ?? '';
}

export function withText(value, locale, defaultLocale, text) {
  const texts = typeof value === 'string' ? { [defaultLocale]: value } : { ...(value ?? {}) };
  texts[locale] = text;

  return texts;
}

/** WCAG 2.2 contrast of a `#RRGGBB` colour against white. */
export function contrastAgainstWhite(hex) {
  const [red, green, blue] = [1, 3, 5].map((offset) => {
    const channel = parseInt(hex.slice(offset, offset + 2), 16) / 255;

    return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
  });

  return 1.05 / (0.2126 * red + 0.7152 * green + 0.0722 * blue + 0.05);
}

/** `null` when the colour is fine, otherwise `format` or `too_light`. */
export function accentColorProblem(hex) {
  if (typeof hex !== 'string' || !HEX.test(hex)) {
    return 'format';
  }

  return contrastAgainstWhite(hex) < MINIMUM_CONTRAST ? 'too_light' : null;
}

/** The server's reasons by their place in the definition, e.g. `zones.body.0` or `style.accentColor`. */
export function violationsByPath(violations) {
  return Object.fromEntries((violations ?? []).map((violation) => [violation.path, violation.message]));
}

export function placementViolation(violations, at) {
  const prefix = `zones.${at.zone}.${at.index}`;
  const path = Object.keys(violations).find((key) => key === prefix || key.startsWith(`${prefix}.`));

  return path === undefined ? null : violations[path];
}

export function isChanged(saved, definition, logo) {
  return logo !== LOGO_KEEP || JSON.stringify(saved) !== JSON.stringify(definition);
}
