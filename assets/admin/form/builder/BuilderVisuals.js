import React from 'react';
import { Icon } from 'sulu-admin-bundle/components';
import styles from './BuilderVisuals.scss';

const h = React.createElement;

const CATEGORIES = ['basic', 'choice', 'price', 'content', 'advanced'];

/** Decorative: the label next to it names the type. `size` in pixels follows the row it sits in. */
export function FieldTile({ icon, category, size = 36 }) {
  const tone = styles[CATEGORIES.includes(category) ? category : 'advanced'];

  return h('span', { className: `${styles.tile} ${tone}`, 'aria-hidden': true, style: { '--hive-tile-size': `${size}px` } }, h(Icon, { name: icon }));
}
