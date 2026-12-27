import React from 'react';
import styles from './Button.scss';
import Icon from './Icon';
import { buttonClasses, classNames } from './components';
import VisuallyHidden from './VisuallyHidden';

const h = React.createElement;

/**
 * `primary` for the one main action of a screen, `accent` for a call to act. An `iconOnly` button keeps its text for
 * screen readers. Whether a `loading` button may be pressed is up to `disabled`. With an `href` it is a link that looks
 * like a button, for a download.
 */
const Button = React.forwardRef(function Button(
  { variant = 'secondary', small = false, iconOnly = false, loading = false, icon, type = 'button', children, ...attributes },
  ref,
) {
  const className = classNames(...buttonClasses({ variant, small, iconOnly, loading }).map((key) => styles[key]));

  const link = typeof attributes.href === 'string';

  return h(link ? 'a' : 'button', { ...attributes, ref, type: link ? undefined : type, 'aria-busy': loading ? 'true' : undefined, className },
    loading ? h('span', { className: styles.spinner, 'aria-hidden': 'true' }) : null,
    icon && !loading ? h(Icon, { name: icon, size: small ? 16 : 18 }) : null,
    iconOnly ? h(VisuallyHidden, null, children) : children);
});

export default Button;
