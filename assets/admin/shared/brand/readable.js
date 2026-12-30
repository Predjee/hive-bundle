// Which text can be read on a colour, as `BrandColors` in PHP decides it for the site and the mails.
// `tests/Fixtures/brand-cases.json` holds both to the same answers.

const READABLE = 4.5;
const DARKEN_STEP = 0.05;

export const isHex = (value) => typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value);

const toHex = (channels) => `#${channels.map((channel) => Math.round(channel).toString(16).padStart(2, '0')).join('')}`;
const WHITE = toHex([255, 255, 255]);
const BLACK = toHex([0, 0, 0]);

const channels = (hex) => [1, 3, 5].map((at) => parseInt(hex.slice(at, at + 2), 16));

function luminance(hex) {
  const [red, green, blue] = channels(hex).map((channel) => channel / 255).map((value) => (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4));

  return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function contrast(one, other) {
  const [darker, lighter] = [luminance(one), luminance(other)].sort((a, b) => a - b);

  return (lighter + 0.05) / (darker + 0.05);
}

const darkened = (hex, share) => toHex(channels(hex).map((channel) => channel * (1 - share)));

/** White or the colour of the text, whichever reads best on it. */
export const textOn = (primary, text) => (contrast(WHITE, primary) >= contrast(text, primary) ? WHITE : text);

/** The colour as text on cards and paper, darkened only as far as it takes to read. */
export function asText(primary, surface) {
  for (let step = 0; step * DARKEN_STEP < 1; step += 1) {
    const color = darkened(primary, step * DARKEN_STEP);
    if (Math.min(contrast(color, surface), contrast(color, WHITE)) >= READABLE) {
      return color;
    }
  }

  return BLACK;
}
