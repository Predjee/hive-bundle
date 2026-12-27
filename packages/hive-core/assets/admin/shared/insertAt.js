export function insertAt(value, insertion, start, end) {
  const text = value ?? '';
  const from = Number.isInteger(start) ? start : text.length;
  const to = Number.isInteger(end) ? end : from;

  return { value: text.slice(0, from) + insertion + text.slice(to), cursor: from + insertion.length };
}
