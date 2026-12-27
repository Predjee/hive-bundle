/**
 * A number filter as a slider over its two boxes: the slider runs between the lowest and highest value found, and a
 * box stays empty while its handle sits at that end, so the filter only narrows once the visitor moves it.
 */

/**
 * The handles' positions from the boxes: within the bounds, the lower never above the upper.
 *
 * @param {string} minText
 * @param {string} maxText
 * @param {number} lowest
 * @param {number} highest
 * @returns {[number, number]}
 */
export function handlesOf(minText, maxText, lowest, highest) {
  const clamp = (value, fallback) => {
    const number = value === null || value === '' || Number.isNaN(Number(value)) ? fallback : Number(value);

    return Math.min(highest, Math.max(lowest, number));
  };
  const low = clamp(minText, lowest);
  const high = clamp(maxText, highest);

  return low <= high ? [low, high] : [high, low];
}

/**
 * The boxes' values from the handles: empty at the ends.
 *
 * @param {number} low
 * @param {number} high
 * @param {number} lowest
 * @param {number} highest
 * @returns {[string, string]}
 */
export function boxesOf(low, high, lowest, highest) {
  return [low <= lowest ? '' : String(low), high >= highest ? '' : String(high)];
}

/**
 * Where a value sits on the track, in percent.
 *
 * @param {number} value
 * @param {number} lowest
 * @param {number} highest
 * @returns {number}
 */
export function percentOf(value, lowest, highest) {
  return highest === lowest ? 0 : ((value - lowest) / (highest - lowest)) * 100;
}
