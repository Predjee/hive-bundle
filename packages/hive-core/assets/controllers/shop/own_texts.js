/** How many fields: one for each unit, one for all of them when there are more than `most`; null while no number is typed. */
export function fieldsFor(units, most) {
  const wanted = Number.parseInt(units, 10)
  if (!Number.isFinite(wanted) || wanted < 1) return null

  return wanted > most ? 1 : wanted
}
