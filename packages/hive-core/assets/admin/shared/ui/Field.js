import React from 'react';
import { classNames } from './components';
import styles from './field.scss';

const h = React.createElement;

/** The Hive text input; `pill` for one inside a sentence. */
export const TextInput = React.forwardRef(function TextInput({ pill = false, className, ...attributes }, ref) {
  return h('input', { ...attributes, ref, className: classNames(styles.input, pill && styles.pill, className) });
});

/** The Hive text area, with the look of `TextInput`. */
export const TextArea = React.forwardRef(function TextArea({ className, ...attributes }, ref) {
  return h('textarea', { ...attributes, ref, className: classNames(styles.input, className) });
});

export function FieldLabel({ as = 'label', className, children, ...attributes }) {
  return h(as, { ...attributes, className: classNames(styles.label, className) }, children);
}

export function Hint({ as = 'span', className, children, ...attributes }) {
  return h(as, { ...attributes, className: classNames(styles.hint, className) }, children);
}
