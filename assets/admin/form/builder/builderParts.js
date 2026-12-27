import React from 'react';
import { Icon } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Button as HiveButton, Icon as HiveIcon } from '../../shared/ui';
import { stepTitle } from './builderState';
import classes from './builder.scss';

const h = React.createElement;

export const t = (key, parameters) => translate(`yiggle_hive.form.builder.${key}`, parameters);

export const stepName = (step) => stepTitle(step) || t('untitled_step');

export const tabId = (key) => `hive-builder-tab-${key}`;

// Sulu's Icon labels itself with its icon name, so decorative icons are wrapped and hidden from screen readers.
export const icon = (name, className) => h('span', { 'aria-hidden': true, className }, h(Icon, { name }));

export const iconButton = (name, label, onClick, disabled = false, focus = undefined) => h(HiveButton, {
  variant: 'ghost',
  small: true,
  iconOnly: true,
  icon: name,
  disabled,
  title: label,
  'data-hive-focus': focus,
  onClick,
}, label);

export const plus = (size = 16) => h('span', { className: classes.addPlus, 'aria-hidden': true }, h(HiveIcon, { name: 'plus', size }));

export const grip = (className) => h('span', { className, 'aria-hidden': true }, h(HiveIcon, { name: 'grip', size: 16 }));

export const labelList = (labels) => h('ul', { className: classes.dialogList }, labels.map((label) => h('li', { key: label }, label)));
