/** The parts of a set as the field keeps them: "2 x MUG-BLUE" on each line. */
export function partsOf(text) {
  return String(text ?? '').split(/[\r\n;]+/).map((line) => line.trim()).filter(Boolean).map((line) => {
    const match = /^(\d{1,4})\s*[x×]\s+(.+)$/iu.exec(line);

    return match ? { units: Math.max(1, Number(match[1])), sku: match[2] } : { units: 1, sku: line };
  });
}

export function textOf(parts) {
  return parts.map(({ units, sku }) => `${units} x ${sku}`).join('\n');
}

/** One more of it when it is in the set already. */
export function withPart(parts, sku) {
  const same = (part) => part.sku.toLowerCase() === sku.toLowerCase();

  return parts.some(same) ? parts.map((part) => (same(part) ? { ...part, units: part.units + 1 } : part)) : [...parts, { units: 1, sku }];
}

export function withUnits(parts, sku, units) {
  return parts.map((part) => (part.sku === sku ? { ...part, units: Math.max(1, Math.min(999, Math.round(Number(units)) || 1)) } : part));
}
