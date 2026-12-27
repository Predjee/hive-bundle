import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { classNames } from '../shared/ui';
import styles from './Picking.scss';

const h = React.createElement;

/** Where somebody is: first the goods, then the boxes. */
export default function Steps({ at }) {
  return h('ol', { className: styles.steps }, ['get', 'pack'].map((step, index) => h('li', { key: step, className: classNames(step === at && styles.now), 'aria-current': step === at ? 'step' : undefined },
    h('strong', { className: styles.number }, index + 1), translate(`yiggle_hive.picking.step.${step}`))));
}
