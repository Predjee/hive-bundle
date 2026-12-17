export const color = {
  ink: '#0F172A',
  muted: '#5B6B82',
  // Below AA as text: only icons, placeholders and dividers.
  faint: '#94A3B8',
  paper: '#FFFFFF',
  canvas: '#FAF9F6',
  sunk: '#F3F1EC',
  line: '#E7E3DA',
  lineStrong: '#D6D0C4',
  // Text in the accent colour is accentInk.
  accent: '#F5A524',
  accentInk: '#B45309',
  accentWash: '#FEF3DC',
  ok: '#1E7A4C',
  okWash: '#E4F4EA',
  okLine: '#A9D8BD',
  wait: '#8A5100',
  waitWash: '#FDF0D9',
  waitLine: '#F0C987',
  bad: '#B42318',
  badWash: '#FDECEA',
  badLine: '#F2B8B1',
  info: '#1D4ED8',
  infoWash: '#E8EEFD',
  infoLine: '#B9C9F7',
  halo: 'rgba(245, 165, 36, 0.45)',
  backdrop: 'rgba(15, 23, 42, 0.45)',
  shadowSoft: 'rgba(15, 23, 42, 0.05)',
  shadowStrong: 'rgba(15, 23, 42, 0.12)',
};

/** Initials are ink on every one. */
export const avatarColors = ['#FDE7B5', '#D6E9FF', '#DCF2E3', '#F6DDE8', '#E6E1FA'];

/** Each pair reaches WCAG 2.2 AA (4.5:1); a pair that is not listed is not used for text. */
export const textOn = {
  ink: ['paper', 'canvas', 'sunk', 'accent', 'accentWash', 'okWash', 'waitWash', 'badWash', 'infoWash', ...avatarColors],
  muted: ['paper', 'canvas', 'sunk'],
  paper: ['ink', 'accentInk', 'ok', 'bad', 'info'],
  accentInk: ['paper', 'canvas', 'accentWash'],
  ok: ['paper', 'okWash'],
  wait: ['paper', 'waitWash'],
  bad: ['paper', 'canvas', 'badWash'],
  info: ['paper', 'infoWash'],
};
