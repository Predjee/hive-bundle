import React from 'react';
import styles from './Card.scss';
import { classNames } from './components';

const h = React.createElement;

const Card = React.forwardRef(function Card({ as = 'div', className, children, ...attributes }, ref) {
  return h(as, { ...attributes, ref, className: classNames(styles.card, className) }, children);
});

export default Card;
