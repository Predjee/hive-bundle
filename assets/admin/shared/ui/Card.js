import React from 'react';
import styles from './Card.scss';
import { classNames } from './components';

const h = React.createElement;

/** `flush` leaves the padding to the content, for a card whose parts reach its edges. */
const Card = React.forwardRef(function Card({ as = 'div', flush = false, className, children, ...attributes }, ref) {
  return h(as, { ...attributes, ref, className: classNames(styles.card, flush && styles.flush, className) }, children);
});

export default Card;
