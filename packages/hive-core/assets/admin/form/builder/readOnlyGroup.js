import React from 'react';
import classes from './readOnlyGroup.scss';

const h = React.createElement;

// A disabled fieldset disables every control of the nested Sulu fields at once.
export const readOnlyGroup = (readOnly, ...children) => (readOnly
  ? h('fieldset', { disabled: true, className: classes.group }, ...children)
  : h(React.Fragment, null, ...children));
