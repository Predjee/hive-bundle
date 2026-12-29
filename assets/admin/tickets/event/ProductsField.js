import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson } from '../../shared/request';
import { Button, Hint, SearchField } from '../../shared/ui';
import styles from '../Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const PAUSE = 250;

const items = (query) => getJson(`/admin/api/hive/catalog/items?${new URLSearchParams(query)}`).then((data) => data.items ?? []);

/** The products of the shop that are this ticket, by article number. */
export default function ProductsField({ id, skus, onChange }) {
  const [search, setSearch] = useState('');
  const [found, setFound] = useState(null);
  const [labels, setLabels] = useState({});
  const unnamed = skus.filter((sku) => labels[sku] === undefined).join('\n');

  useEffect(() => {
    if (unnamed !== '') {
      items({ skus: unnamed }).then((rows) => setLabels((known) => ({ ...known, ...Object.fromEntries(unnamed.split('\n').map((sku) => [sku, null])), ...Object.fromEntries(rows.map((row) => [row.sku, row.label])) })), () => {});
    }
  }, [unnamed]);
  useEffect(() => {
    if (search.trim() === '') {
      setFound(null);

      return undefined;
    }
    const timer = setTimeout(() => items({ search }).then(setFound, () => setFound([])), PAUSE);

    return () => clearTimeout(timer);
  }, [search]);

  const add = (row) => {
    setLabels({ ...labels, [row.sku]: row.label });
    setSearch('');
    if (!skus.includes(row.sku)) {
      onChange([...skus, row.sku]);
    }
  };

  return h('div', { className: styles.products, role: 'group', 'aria-labelledby': `${id}-label` },
    h('strong', { id: `${id}-label` }, t('kind_products')),
    h(Hint, null, t('kind_products_text')),
    skus.length > 0 && h('ul', { className: styles.list }, skus.map((sku) => h('li', { key: sku, className: styles.person },
      h('span', { className: styles.what }, labels[sku] ?? sku, h('span', { className: styles.sub }, sku)),
      h(Button, { small: true, iconOnly: true, icon: 'trash', onClick: () => onChange(skus.filter((other) => other !== sku)) }, t('kind_remove', { name: labels[sku] ?? sku }))))),
    h(SearchField, { id, label: t('search'), value: search, onChange: setSearch }),
    found !== null && (found.length === 0
      ? h('p', { className: styles.sub, role: 'status' }, t('not_found'))
      : h('ul', { className: styles.list, 'aria-label': t('found') }, found.map((row) => h('li', { key: row.sku },
        h('button', { type: 'button', className: styles.found, onClick: () => add(row) }, row.label, h('span', { className: styles.sub }, row.sku)))))));
}
