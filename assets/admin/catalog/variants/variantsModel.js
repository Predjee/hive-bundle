// Free of React so they can be tested on their own.

/** How many variants a choice of axis values makes, and how many of those exist already. */
export function generationCount(axes, chosen, variants) {
  const lists = axes.map((axis) => (chosen[axis.code] ?? []).filter((code) => axis.values.some((value) => value.code === code)));
  if (lists.some((list) => list.length === 0)) {
    return { total: 0, existing: 0, made: 0 };
  }

  const combinations = lists.reduce((all, list) => all.flatMap((combination) => list.map((code) => [...combination, code])), [[]]);
  const idOf = (axis, code) => axis.values.find((value) => value.code === code)?.id;
  const existing = combinations.filter((combination) => variants.some((variant) => axes.every((axis, index) => variant.axes[axis.code] === idOf(axis, combination[index])))).length;

  return { total: combinations.length, existing, made: combinations.length - existing };
}

/** A variant's axis values as one readable line: "Red · L". */
export function axisLabel(axes, variant) {
  return axes.map((axis) => axis.values.find((value) => value.id === variant.axes[axis.code])?.label ?? '?').join(' · ');
}

/** Keeps an axis's chosen codes in the axis's own order, so generated variants follow it. */
export function inAxisOrder(axis, chosen) {
  const codes = chosen[axis.code] ?? [];

  return { ...chosen, [axis.code]: axis.values.map((value) => value.code).filter((code) => codes.includes(code)) };
}
