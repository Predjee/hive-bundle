import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button } from '../shared/ui';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.stop.${key}`, parameters);

/** A product that comes later, or one that is done. */
export default function StopRow({ product, editable, busy, onChoose, onUndo }) {
  const missing = product.settled ? product.units - product.picked : 0;

  return h('li', { className: styles.row },
    h('span', { className: styles.place }, product.place ?? t('no_place')),
    h('span', { className: styles.what }, h('span', null, h('strong', null, `${product.settled ? product.picked : product.units} ×`), ' ', product.label)),
    missing > 0 && h(Badge, { tone: 'warning' }, t('missing', { count: missing })),
    editable && (product.settled
      ? h(Button, { variant: 'ghost', small: true, disabled: busy, onClick: onUndo }, t('undo'))
      : h(Button, { variant: 'ghost', small: true, disabled: busy, onClick: onChoose }, t('first'))));
}
