// Free of React so they can be tested on their own.

const KEY_SEPARATOR = '\u001f';

/** How many variants a choice of axis values makes, and how many of those exist already. */
export function generationCount(axes, chosen, variants) {
  const lists = axes.map((axis) => chosenIds(axis, chosen[axis.code] ?? []));
  if (lists.some((list) => list.length === 0)) {
    return { total: 0, existing: 0, made: 0 };
  }

  const combinations = lists.reduce((all, list) => all.flatMap((combination) => list.map((id) => [...combination, id])), [[]]);
  const made = new Set(variants.map((variant) => axes.map((axis) => variant.axes[axis.code]).join(KEY_SEPARATOR)));
  const existing = combinations.filter((combination) => made.has(combination.join(KEY_SEPARATOR))).length;

  return { total: combinations.length, existing, made: combinations.length - existing };
}

/** Keeps an axis's chosen codes in the axis's own order, so generated variants follow it. */
export function inAxisOrder(axis, chosen) {
  const codes = new Set(chosen[axis.code] ?? []);

  return { ...chosen, [axis.code]: axis.values.map((value) => value.code).filter((code) => codes.has(code)) };
}

/** The ids of the chosen codes the axis has, in the order chosen. */
function chosenIds(axis, codes) {
  const idByCode = new Map(axis.values.map((value) => [value.code, value.id]));

  return codes.filter((code) => idByCode.has(code)).map((code) => idByCode.get(code));
}
