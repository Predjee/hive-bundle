import React from 'react';
import styles from './ThumbnailFieldTransformer.scss';

const h = React.createElement;

/** The product's picture, small; a quiet placeholder keeps the rows aligned when there is none. */
export default class ThumbnailFieldTransformer {
  transform(value) {
    return typeof value === 'string' && value !== ''
      ? h('img', { className: styles.thumbnail, src: value, alt: '', loading: 'lazy' })
      : h('span', { className: styles.empty, 'aria-hidden': 'true' });
  }
}
