import React from 'react';
import { classNames } from '../components';
import styles from './Frames.scss';

const h = React.createElement;

// The four screen types every Hive view is one of. A view draws its content into a frame; margins, columns and the
// save bar's place are the frame's.

/** The page itself: one per screen, around its frame, so every screen reads the same. */
export const Page = React.forwardRef(function Page({ children, className, ...attributes }, ref) {
  return h('div', { ...attributes, ref, className: classNames(styles.page, className) }, children);
});

/** One record in sections: an index (optional), the sections, a column beside them on wide screens, a save bar. */
export const DocumentFrame = React.forwardRef(function DocumentFrame({ index = null, aside = null, footer = null, children, ...attributes }, ref) {
  return h(Page, { ...attributes, ref },
    h('div', { className: classNames(styles.document, aside && styles.withAside, !index && styles.noIndex) },
      index,
      h('div', { className: styles.main }, children, footer),
      aside ? h('aside', { className: styles.aside }, aside) : null));
});

/** A list whose rows open their record, at a measure that keeps a row readable; `wide` for a table or a calendar. */
export function ListFrame({ wide = false, children, ...attributes }) {
  return h(Page, attributes, h('div', { className: classNames(styles.list, wide && styles.wide) }, children));
}

/** A list, and the record chosen in it beside it; `narrow` shows only one of them. */
export function WorkspaceFrame({ list, detail, narrow = false, ...attributes }) {
  return h(Page, attributes,
    narrow
      ? h('div', { className: styles.main }, detail ?? list)
      : h('div', { className: styles.workspace }, h('div', { className: styles.main }, list), h('div', { className: styles.main }, detail)));
}

/** What needs attention across the top, then cards that each lead to what they summarise. */
export function DashboardFrame({ attention = null, children, ...attributes }) {
  return h(Page, attributes,
    h('div', { className: styles.dashboard },
      attention ? h(FullWidth, null, attention) : null,
      children));
}

/** A part of a dashboard that takes the whole row, such as a table or an empty state. */
export function FullWidth({ children }) {
  return h('div', { className: styles.fullWidth }, children);
}

/** A canvas, the panel that edits what is chosen on it, and the save bar under both. */
export function BuilderFrame({ before = null, canvas, panel, footer = null, ...attributes }) {
  return h(Page, attributes,
    before,
    h('div', { className: styles.builder },
      h('div', { className: styles.main }, canvas),
      h('div', { className: styles.main }, panel),
      footer ? h('div', { className: styles.footer }, footer) : null));
}
