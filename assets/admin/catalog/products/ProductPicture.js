import React from 'react';
import { classNames } from '../../shared/ui';
import styles from './Products.scss';

const h = React.createElement;

/** The product's picture; a quiet placeholder keeps rows aligned when there is none. */
export default function ProductPicture({ src, large = false }) {
  return typeof src === 'string' && src !== ''
    ? h('img', { className: classNames(styles.picture, large && styles.large), src, alt: '', loading: 'lazy' })
    : h('span', { className: classNames(styles.picture, styles.none, large && styles.large), 'aria-hidden': 'true' });
}
