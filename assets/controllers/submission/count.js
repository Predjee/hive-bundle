/** The next number, within what the field takes; an empty field counts as its lowest. */
export function stepped({ value, min, max }, by) {
  const lowest = Number(min) || 0
  const highest = max === "" || max === undefined ? Infinity : Number(max)

  return Math.min(highest, Math.max(lowest, (Number.parseInt(value, 10) || lowest) + by))
}
