import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button, FieldLabel, TextInput, classNames } from '../shared/ui';
import { counted } from './pickingModel';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.picking.stop.${key}`, parameters);

function Shortage({ product, busy, onPick, onCancel }) {
  const [units, setUnits] = useState(product.picked);
  const id = `hive-pick-${product.key}`;

  return h('div', { className: styles.shortage },
    h(FieldLabel, { htmlFor: id }, t('how_many')),
    h('div', { className: styles.scanRow },
      h(TextInput, { id, type: 'number', inputMode: 'numeric', min: 0, max: product.units, value: units, onChange: (event) => setUnits(event.target.value) }),
      h(Button, { variant: 'primary', disabled: busy, onClick: () => onPick(counted(units, product.units), true) }, t('confirm')),
      h(Button, { variant: 'ghost', disabled: busy, onClick: onCancel }, t('cancel'))));
}

function Boxes({ boxes }) {
  return h('ul', { className: styles.into }, boxes.map((box, index) => h('li', { key: index, className: classNames(box.picked >= box.units && styles.full) },
    h('strong', null, t('box', { box: box.box })), ` ${box.units}×`, box.text && h('em', null, box.text))));
}

/** One product: where it lies, how many, and in which boxes they go. */
export default function PickStop({ product, hasBoxes, editable, busy, onPick }) {
  const [isShort, setIsShort] = useState(false);
  const texts = hasBoxes ? [] : product.boxes.map((box) => box.text).filter(Boolean);

  return h('li', { className: classNames(styles.stop, product.settled && styles.settled) },
    h('div', { className: styles.stopHead },
      product.picture ? h('img', { className: styles.picture, src: product.picture, alt: '', loading: 'lazy' }) : h('span', { className: styles.picture, 'aria-hidden': 'true' }),
      h('div', { className: styles.what },
        h('span', { className: styles.place }, product.place ?? t('no_place')),
        h('strong', null, product.label),
        h('span', { className: styles.sub }, [product.number, product.barcode].filter(Boolean).join(' · ')),
        texts.map((text, index) => h('em', { key: index, className: styles.text }, text))),
      h('div', { className: styles.units },
        h('strong', null, product.units),
        product.picked > 0 && h('span', { className: styles.sub }, t('picked', { picked: product.picked })))),
    hasBoxes && h(Boxes, { boxes: product.boxes }),
    product.settled && product.picked < product.units && h(Badge, { tone: 'warning' }, t('missing', { count: product.units - product.picked })),
    editable && isShort && !product.settled && h(Shortage, { product, busy, onPick, onCancel: () => setIsShort(false) }),
    editable && !isShort && !product.settled && h('div', { className: styles.actions },
      h(Button, { variant: 'primary', icon: 'check', disabled: busy, onClick: () => onPick(product.units, false) }, product.units === 1 ? t('one') : t('all', { count: product.units })),
      h(Button, { disabled: busy, onClick: () => setIsShort(true) }, t('not_enough'))),
    editable && product.settled && h(Button, { variant: 'ghost', small: true, disabled: busy, onClick: () => { setIsShort(false); onPick(0, false); } }, t('undo')));
}
