import React from 'react';
import styles from './Badge.scss';
import { classNames } from './components';
import Icon from './Icon';

const h = React.createElement;

const TONES = ['neutral', 'accent', 'warning', 'success', 'danger', 'info'];

/** A dot or an icon repeats the colour, never the meaning; `wrap` lets a long text break over lines. */
export default function Badge({ tone = 'neutral', icon = null, wrap = false, children }) {
  const toneClass = styles[TONES.includes(tone) ? tone : 'neutral'];

  return h('span', { className: classNames(styles.badge, toneClass, icon && styles.withIcon, wrap && styles.wrap) },
    icon ? h(Icon, { name: icon, size: 14 }) : null,
    children);
}
