import { asText, isHex, textOn } from './readable.js';

const COLORS = ['primary', 'onPrimary', 'primaryText', 'text', 'muted', 'border', 'surface', 'background', 'danger'];
const RADII = ['small', 'medium', 'large'];

const isEmpty = (value) => value === null || value === undefined || value === '';

/**
 * What an empty field shows: the value of the configuration and the host's providers. Colours that nobody set go along
 * with the primary that somebody fills in, as they will on the site.
 */
export function beneathOf(data) {
  const beneath = data?._preview?.beneath ?? {};
  const own = (field) => (isEmpty(data?.[field]) ? beneath[field] : data[field]);
  const [primary, text, surface] = ['primaryColor', 'textColor', 'surfaceColor'].map(own);
  if (primary === beneath.primaryColor || ![primary, text, surface].every(isHex)) {
    return beneath;
  }
  const following = { onPrimaryColor: () => textOn(primary, text), primaryTextColor: () => asText(primary, surface) };

  return { ...beneath, ...Object.fromEntries((data._preview.follows ?? []).map((field) => [field, following[field]()])) };
}

export function previewValues(data) {
  const beneath = beneathOf(data);
  const fonts = data?._preview?.fonts ?? {};
  const value = (field) => (isEmpty(data?.[field]) ? beneath[field] : data[field]);

  return {
    colors: Object.fromEntries(COLORS.map((role) => [role, value(`${role}Color`)])),
    radii: Object.fromEntries(RADII.map((radius) => [radius, `${Number(value(`${radius}Radius`)) || 0}px`])),
    bodyFont: fonts[value('bodyFont')] ?? 'inherit',
    headingFont: fonts[value('headingFont')] ?? 'inherit',
  };
}
