import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button } from '../shared/ui';
import { stateOf } from './pickingModel';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.box.${key}`, parameters);

const TONES = { picking: 'neutral', ready: 'success', short: 'warning', empty: 'warning', ended: 'danger' };

/** An order in the round: what is in its box, and out it goes. */
export default function PickBox({ order, hasBoxes, editable, busy, slipUrl, onPack, onLeave }) {
  const state = stateOf(order);
  const mayGo = state === 'ready' || (state === 'short' && !order.pickedUp);

  return h('li', { className: styles.box },
    h('div', { className: styles.boxHead },
      hasBoxes && h('strong', { className: styles.number, 'aria-label': t('number', { box: order.box }) }, order.box),
      h('div', { className: styles.what },
        h('strong', null, order.customer ?? order.reference),
        h('span', { className: styles.sub }, [order.reference, order.method].filter(Boolean).join(' · '))),
      h(Badge, { tone: TONES[state] }, t(`state.${state}`))),
    h('ul', { className: styles.contents }, order.goods.map((goods, index) => h('li', { key: index }, t('of', { picked: goods.picked, units: goods.units, product: goods.label }), goods.text && h('em', { className: styles.text }, goods.text)))),
    state === 'short' && h('p', { className: styles.sub }, order.pickedUp ? t('short_pick_up') : t('short')),
    state === 'empty' && h('p', { className: styles.sub }, t('empty')),
    state === 'ended' && h('p', { className: styles.sub }, t('ended')),
    editable && h('div', { className: styles.actions },
      mayGo && h(Button, { variant: 'primary', icon: order.pickedUp ? 'bag' : 'truck', disabled: busy, onClick: onPack }, order.pickedUp ? t('ready') : t('send')),
      mayGo && h(Button, { href: slipUrl, target: '_blank', rel: 'noopener' }, t('slip')),
      h(Button, { variant: 'ghost', disabled: busy, onClick: onLeave }, state === 'ended' ? t('remove') : t('leave'))));
}
