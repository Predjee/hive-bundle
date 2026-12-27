import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button } from '../shared/ui';
import styles from './Warehouse.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.warehouse.${key}`, parameters);

/** One place with what lies there; a product leads to where else it lies. */
export default function PlaceRow({ place, editable, onProduct, onChange, onRemove }) {
  return h('li', { className: styles.row },
    h('strong', { className: styles.code }, place.code),
    h('div', { className: styles.what },
      place.reserve && h('span', null, h(Badge, null, t('places.is_reserve'))),
      place.goods.length === 0
        ? h('span', { className: styles.sub }, t('places.empty'))
        : place.goods.map((goods) => h('span', { key: goods.item },
          `${goods.units} × `,
          goods.label === null
            ? t('gone')
            : h('button', { type: 'button', className: styles.link, onClick: () => onProduct(goods) }, goods.label)))),
    editable && h('span', { className: styles.actions },
      h(Button, { small: true, onClick: () => onChange(place) }, t('places.change')),
      place.goods.length === 0 && h(Button, { small: true, variant: 'ghost', onClick: () => onRemove(place) }, t('places.remove'))));
}
