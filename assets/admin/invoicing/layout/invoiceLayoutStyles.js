import { color, ensureStylesheet, focusRing, font, fontSize, motion, radius, shadow, space } from '../../shared/ui';

const STYLESHEET_ID = 'yh-invoice-layout-styles';

// The page keeps A4's proportions; the zones sit where the renderer puts them, so the editor reads as the invoice.
const CSS = `
.yh-il { display: grid; grid-template-columns: minmax(420px, 640px) minmax(320px, 1fr); gap: ${space.xl}px; align-items: start; max-width: 1200px; padding-bottom: ${space.xl}px; font-family: ${font.family}; color: ${color.ink}; }
@media (max-width: 1100px) { .yh-il { grid-template-columns: 1fr; } }
.yh-il__version { display: flex; flex-wrap: wrap; align-items: center; gap: ${space.s}px ${space.m}px; margin: 0 0 ${space.m}px; font-family: ${font.family}; }
.yh-il__version p { margin: 0; color: ${color.muted}; font-size: ${fontSize.small}px; }
.yh-il__viewing { display: grid; gap: ${space.s}px; max-width: 1200px; margin: 0 0 ${space.m}px; font-family: ${font.family}; }
.yh-il__viewing-actions { display: flex; flex-wrap: wrap; gap: ${space.s}px; }

.yh-il-versions { max-width: 880px; padding-bottom: ${space.xl}px; font-family: ${font.family}; color: ${color.ink}; }
.yh-il-versions__header { display: flex; align-items: center; justify-content: space-between; gap: ${space.m}px; margin: 0 0 ${space.m}px; }
.yh-il-versions__title { margin: 0; font-size: ${fontSize.title}px; font-weight: 700; }
.yh-il-versions__title:focus { outline: none; }
.yh-il-versions__table { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid ${color.line}; border-radius: ${radius.card}px; background: ${color.paper}; box-shadow: ${shadow.rest}; overflow: hidden; font-size: ${fontSize.body}px; }
.yh-il-versions__caption { caption-side: top; padding: 0 0 ${space.m}px; color: ${color.muted}; font-size: ${fontSize.small}px; text-align: left; }
.yh-il-versions__table th, .yh-il-versions__table td { padding: ${space.m}px ${space.l}px; border-bottom: 1px solid ${color.line}; text-align: left; vertical-align: middle; }
.yh-il-versions__table thead th { background: ${color.sunk}; color: ${color.muted}; font-size: ${fontSize.small}px; font-weight: 600; }
.yh-il-versions__table tbody tr:last-child > * { border-bottom: 0; }
.yh-il-versions__table tbody th { font-weight: 600; white-space: nowrap; }
.yh-il-versions__table .yh-il-versions__count { text-align: right; font-variant-numeric: tabular-nums; }
.yh-il-versions__action { text-align: right; white-space: nowrap; }
.yh-il-versions__badge { margin-left: ${space.s}px; }
.yh-il-versions__unknown { color: ${color.muted}; }

.yh-il-page { position: relative; aspect-ratio: 210 / 297; box-sizing: border-box; padding: 6% 7%; border: 1px solid ${color.line}; border-radius: 4px; background: ${color.paper}; box-shadow: ${shadow.lifted}; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: auto auto auto auto 1fr auto; grid-template-areas: "header_left header_right" "address_window details" "body body" ". totals" "notes notes" "footer footer"; gap: ${space.m}px ${space.l}px; align-content: start; }
.yh-il-page__rule { position: absolute; left: 7%; right: 7%; top: 0; height: 4px; border-radius: 0 0 4px 4px; }

.yh-il-zone { min-height: 56px; margin: 0; padding: ${space.s}px; border: 1px dashed ${color.line}; border-radius: ${radius.field}px; transition: border-color ${motion.duration} ease, background-color ${motion.duration} ease, opacity ${motion.duration} ease; }
.yh-il-zone__title { margin: 0 0 ${space.xs}px; color: ${color.muted}; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
.yh-il-zone__list { display: flex; flex-direction: column; gap: ${space.xs}px; margin: 0; padding: 0; list-style: none; }
.yh-il-zone--target { border-color: ${color.accent}; background: ${color.accentWash}; }
.yh-il-zone--closed { opacity: .45; }
.yh-il-zone--footer { align-self: end; }

.yh-il-block { display: flex; align-items: center; gap: ${space.s}px; width: 100%; box-sizing: border-box; min-height: 36px; margin: 0; padding: 6px ${space.s}px; border: 1px solid ${color.lineStrong}; border-radius: 10px; background: ${color.paper}; color: ${color.ink}; font-family: ${font.family}; font-size: ${fontSize.small}px; font-weight: 600; text-align: left; cursor: pointer; transition: border-color ${motion.duration} ease, box-shadow ${motion.duration} ease, transform ${motion.duration} ${motion.ease}; }
.yh-il-block[draggable="true"] { cursor: grab; }
.yh-il-block:hover { border-color: ${color.muted}; }
.yh-il-block:focus-visible { outline: ${focusRing.outline}; outline-offset: ${focusRing.offset}; box-shadow: ${focusRing.halo}; }
.yh-il-block[aria-pressed="true"] { border-color: ${color.ink}; box-shadow: inset 3px 0 0 ${color.accent}; }
.yh-il-block--invalid { border-color: ${color.badLine}; background: ${color.badWash}; }
.yh-il-block--unavailable { border-style: dashed; color: ${color.muted}; }
.yh-il-block__label { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.yh-il-block__grip { color: ${color.faint}; }
.yh-il-block__error { margin: 2px 0 0; color: ${color.bad}; font-size: 12px; }

.yh-il-tools { display: flex; flex-wrap: wrap; align-items: center; gap: ${space.s}px; margin-top: ${space.s}px; }

.yh-il-panel { position: sticky; top: ${space.l}px; }
.yh-il-panel__title { margin: 0; color: ${color.ink}; font-size: ${fontSize.body}px; font-weight: 700; }
.yh-il-tabs { display: flex; gap: ${space.xs}px; margin: 0 0 ${space.l}px; padding: ${space.xs}px; border-radius: ${radius.pill}px; background: ${color.sunk}; }
.yh-il-tab { flex: 1; min-height: 36px; margin: 0; padding: 0 ${space.m}px; border: 0; border-radius: ${radius.pill}px; background: transparent; color: ${color.muted}; font-family: ${font.family}; font-size: ${fontSize.small}px; font-weight: 700; cursor: pointer; transition: background-color ${motion.duration} ease, color ${motion.duration} ease; }
.yh-il-tab[aria-selected="true"] { background: ${color.paper}; color: ${color.ink}; box-shadow: ${shadow.rest}; }
.yh-il-tab:focus-visible { outline: ${focusRing.outline}; outline-offset: ${focusRing.offset}; }

.yh-il-fields { display: flex; flex-direction: column; gap: ${space.l}px; }
.yh-il-field { display: flex; flex-direction: column; gap: 6px; margin: 0; padding: 0; border: 0; }
.yh-il-field__label { color: ${color.ink}; font-size: ${fontSize.small}px; font-weight: 700; }
.yh-il-field__help { margin: 0; color: ${color.muted}; font-size: ${fontSize.small}px; }
.yh-il-field__error { margin: 0; color: ${color.bad}; font-size: ${fontSize.small}px; }
.yh-il-textarea { min-height: 88px; padding: 10px 14px; line-height: 1.5; resize: vertical; }

.yh-il-switch { display: flex; align-items: center; gap: ${space.m}px; }
.yh-il-color { display: flex; align-items: center; gap: ${space.s}px; }
.yh-il-color__swatch { flex: none; width: ${40}px; height: ${40}px; padding: 0; border: 1px solid ${color.lineStrong}; border-radius: ${radius.field}px; background: none; cursor: pointer; }
.yh-il-color__swatch:focus-visible { outline: ${focusRing.outline}; outline-offset: ${focusRing.offset}; }
.yh-il-color__sample { font-size: ${fontSize.body}px; font-weight: 700; }

.yh-il-logo { display: flex; align-items: center; gap: ${space.m}px; }
.yh-il-logo__thumb { display: grid; place-items: center; flex: none; width: 64px; height: 48px; overflow: hidden; border: 1px solid ${color.line}; border-radius: 8px; background: ${color.canvas}; color: ${color.muted}; }
.yh-il-logo__thumb img { max-width: 100%; max-height: 100%; }
.yh-il-logo__name { flex: 1; min-width: 0; overflow: hidden; color: ${color.muted}; font-size: ${fontSize.small}px; text-overflow: ellipsis; white-space: nowrap; }

.yh-il-palette { display: flex; flex-direction: column; gap: ${space.s}px; margin: 0; padding: 0; list-style: none; }
.yh-il-palette__item { display: grid; grid-template-columns: 1fr minmax(150px, 190px); align-items: center; gap: ${space.s}px; padding: ${space.s}px ${space.s}px ${space.s}px ${space.m}px; border: 1px solid ${color.line}; border-radius: ${radius.field}px; background: ${color.paper}; font-size: ${fontSize.small}px; font-weight: 600; }
.yh-il-palette__item[draggable="true"] { cursor: grab; }
.yh-il-palette__name { display: flex; align-items: center; gap: ${space.s}px; }
`;

export function ensureInvoiceLayoutStyles() {
  ensureStylesheet(STYLESHEET_ID, CSS);
}
