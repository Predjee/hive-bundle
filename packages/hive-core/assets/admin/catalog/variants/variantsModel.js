// Free of React so they can be tested on their own.

const KEY_SEPARATOR = '\u001f';

/** How many variants a choice of axis values makes, and how many of those exist already. */
export function generationCount(axes, chosen, variants) {
  const combinations = combinationsOf(axes, chosen);
  const existing = combinations.length - newOnes(axes, combinations, variants).length;

  return { total: combinations.length, existing, made: combinations.length - existing };
}

/** The value codes, in axis order, of the first variants a choice would make that do not exist yet. */
export function newCombinations(axes, chosen, variants, limit) {
  return newOnes(axes, combinationsOf(axes, chosen), variants).slice(0, limit).map((combination) => combination.map((value) => value.code));
}

/** Every combination of the chosen values, as `{id, code}` per axis; none while an axis has no choice. */
function combinationsOf(axes, chosen) {
  const lists = axes.map((axis) => chosenValues(axis, chosen[axis.code] ?? []));
  if (lists.some((list) => list.length === 0)) {
    return [];
  }

  return lists.reduce((all, list) => all.flatMap((combination) => list.map((value) => [...combination, value])), [[]]);
}

function newOnes(axes, combinations, variants) {
  const made = new Set(variants.map((variant) => axes.map((axis) => variant.axes[axis.code]).join(KEY_SEPARATOR)));

  return combinations.filter((combination) => !made.has(combination.map((value) => value.id).join(KEY_SEPARATOR)));
}

/** Keeps an axis's chosen codes in the axis's own order, so generated variants follow it. */
export function inAxisOrder(axis, chosen) {
  const codes = new Set(chosen[axis.code] ?? []);

  return { ...chosen, [axis.code]: axis.values.map((value) => value.code).filter((code) => codes.has(code)) };
}

/** The chosen codes the axis has, in the order chosen, with their ids. */
function chosenValues(axis, codes) {
  const idByCode = new Map(axis.values.map((value) => [value.code, value.id]));

  return codes.filter((code) => idByCode.has(code)).map((code) => ({ id: idByCode.get(code), code }));
}
