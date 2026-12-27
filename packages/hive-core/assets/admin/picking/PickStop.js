import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, FieldLabel, TextInput, classNames } from '../shared/ui';
import { counted } from './pickingModel';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.stop.${key}`, parameters);

function Shortage({ product, busy, onPick, onCancel }) {
  const [units, setUnits] = useState(product.picked);
  const id = `hive-pick-${product.key}`;

  return h('div', { className: styles.shortage },
    h(FieldLabel, { htmlFor: id }, t('how_many', { count: product.units })),
    h('div', { className: styles.scanRow },
      h(TextInput, { id, type: 'number', inputMode: 'numeric', min: 0, max: product.units, value: units, onChange: (event) => setUnits(event.target.value) }),
      h(Button, { variant: 'primary', disabled: busy, onClick: () => onPick(counted(units, product.units), true) }, t('confirm')),
      h(Button, { variant: 'ghost', disabled: busy, onClick: onCancel }, t('cancel'))));
}

function Boxes({ boxes }) {
  return h('ul', { className: styles.into }, boxes.map((box, index) => h('li', { key: index, className: classNames(box.picked >= box.units && styles.full) },
    h('strong', { className: styles.number, 'aria-hidden': true }, box.box), h('span', null, t('put', { units: box.units, box: box.box }), box.text && h('em', { className: styles.text }, translate('yiggle_hive.picking.own_text', { text: box.text }))))));
}

/** The one thing to do now: where to go, what to take, how many, and into which box. */
export default function PickStop({ product, position, stops, hasBoxes, editable, busy, onPick, children }) {
  const [isShort, setIsShort] = useState(false);
  const texts = hasBoxes ? [] : product.boxes.map((box) => box.text).filter(Boolean);

  return h('section', { className: styles.stop, 'aria-label': t('now') },
    h('p', { className: styles.sub }, t('position', { position, stops })),
    h('div', { className: styles.stopHead },
      product.picture && h('img', { className: styles.picture, src: product.picture, alt: '' }),
      h('div', { className: styles.what },
        h('span', { className: styles.place }, product.place === null ? t('no_place') : t('go_to', { place: product.place })),
        h('p', { className: styles.take }, h('strong', { className: styles.units }, `${product.units} ×`), ' ', product.label),
        h('span', { className: styles.sub }, [product.number, product.barcode].filter(Boolean).join(' · ')),
        texts.map((text, index) => h('em', { key: index, className: styles.text }, translate('yiggle_hive.picking.own_text', { text }))))),
    hasBoxes && h(Boxes, { boxes: product.boxes }),
    product.picked > 0 && h('p', { className: styles.good }, t('picked', { picked: product.picked, units: product.units })),
    editable && isShort && h(Shortage, { product, busy, onPick, onCancel: () => setIsShort(false) }),
    editable && !isShort && h('div', { className: styles.actions },
      h(Button, { variant: 'primary', icon: 'check', disabled: busy, onClick: () => onPick(product.units, false) }, product.units === 1 ? t('one') : t('all', { count: product.units })),
      h(Button, { disabled: busy, onClick: () => setIsShort(true) }, product.units === 1 ? t('none_there') : t('not_enough'))),
    children);
}
