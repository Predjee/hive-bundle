import React from 'react';
import styles from './Avatar.scss';
import { classNames, colorIndexOf, initialsOf } from './components';
import { avatarColors } from './tokens';

const h = React.createElement;

/**
 * Hidden from screen readers, which read the name. `colorKey` (an e-mail address, an id) keeps the colour when the name
 * is spelled differently.
 */
export default function Avatar({ name, colorKey = name, small = false, large = false }) {
  const tone = colorIndexOf(colorKey, avatarColors.length);

  return h('span', {
    className: classNames(styles.avatar, styles[`tone${tone}`], small && styles.small, large && styles.large),
    'aria-hidden': 'true',
  }, initialsOf(name));
}
