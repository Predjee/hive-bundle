import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { shortMoment } from '../shared/moments';
import { getJson } from '../shared/request';
import { Badge, Button, Card, Note } from '../shared/ui';
import { differenceOf, factsOf } from './warehouseModel';
import styles from './Warehouse.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.warehouse.${key}`, parameters);

function Moves({ item }) {
  const [moves, setMoves] = useState(null);
  const [error, setError] = useState(null);
  const load = (event) => {
    if (event.currentTarget.open) {
      getJson(`/admin/api/hive/warehouse/products/${encodeURIComponent(item)}`).then((product) => setMoves(product.moves), (refused) => setError(refused.message || translate('yiggle_hive.admin.request_failed')));
    }
  };

  return h('details', { className: styles.moves, onToggle: load }, h('summary', null, t('moves.title')),
    error && h(Note, { tone: 'attention' }, error),
    moves?.length === 0 && h('p', { className: styles.sub }, t('moves.none')),
    h('ul', { className: styles.list }, (moves ?? []).map((move) => h('li', { key: move.id },
      h('span', null, t(`moves.${move.kind}`, { count: move.units, from: move.from ?? '', to: move.to ?? '', order: move.order ?? '' })),
      h('span', { className: styles.sub }, [shortMoment(move.at, interfaceLocale()), move.by].filter(Boolean).join(' · '))))));
}

/** One product: where it lies, whether that is what the stock says, and what can be done with it. */
export default function ProductCard({ product, editable, onAct }) {
  const difference = differenceOf(product);

  return h(Card, { as: 'article', className: styles.product },
    h('div', { className: styles.head },
      product.picture && h('img', { className: styles.picture, src: product.picture, alt: '' }),
      h('div', { className: styles.what },
        h('h3', { className: styles.name }, product.label),
        h('span', { className: styles.sub }, [product.number, product.barcode].filter(Boolean).join(' · ')),
        h('span', null, factsOf(product).map(([key, count]) => t(key, { count })).join(' · '))),
      editable && h(Button, { variant: 'primary', onClick: () => onAct('put-in', product) }, t('put_in.action'))),
    difference && h(Note, { tone: difference[0] === 'too_many' ? 'attention' : undefined }, t(difference[0], { count: difference[1] })),
    h('ul', { className: styles.list }, product.places.map((place) => h('li', { key: place.id, className: styles.row },
      h('strong', { className: styles.code }, place.code),
      h('span', { className: styles.what }, h('span', null, t('units', { count: place.units })), place.reserve && h('span', null, h(Badge, null, t('places.is_reserve')))),
      editable && h('span', { className: styles.actions },
        h(Button, { small: true, onClick: () => onAct('move', product, place) }, t('move.action')),
        h(Button, { small: true, onClick: () => onAct('count', product, place) }, t('count.action')))))),
    h(Moves, { key: product.onShelves, item: product.item }));
}
