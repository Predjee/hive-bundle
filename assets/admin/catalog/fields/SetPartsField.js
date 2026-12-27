import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson } from '../../shared/request';
import { Button, SearchField, TextInput } from '../../shared/ui';
import { localeOf } from './CreatableField';
import styles from './SetPartsField.scss';
import { partsOf, textOf, withPart, withUnits } from './setPartsText';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.set.${key}`, parameters);
const PAUSE = 250;

const items = (query) => getJson(`/admin/api/hive/catalog/items?${new URLSearchParams(query)}`).then((data) => data.items ?? []);

/** What is in a set: products and variants found by name or article number, each with how many. */
export default function SetPartsField({ dataPath, disabled, formInspector, onChange, onFinish, value }) {
  const locale = localeOf(formInspector);
  const [search, setSearch] = useState('');
  const [found, setFound] = useState(null);
  const [labels, setLabels] = useState({});
  const parts = partsOf(value);
  const unnamed = parts.map((part) => part.sku).filter((sku) => labels[sku.toLowerCase()] === undefined).join('\n');
  const id = `hive-set-${String(dataPath ?? '').replace(/\W+/g, '-')}`;

  useEffect(() => {
    if (unnamed !== '') {
      items({ locale, skus: unnamed }).then((rows) => setLabels((known) => ({
        ...known,
        ...Object.fromEntries(unnamed.split('\n').map((sku) => [sku.toLowerCase(), null])),
        ...Object.fromEntries(rows.map((row) => [row.sku.toLowerCase(), row.label])),
      })), () => {});
    }
  }, [unnamed, locale]);
  useEffect(() => {
    if (search.trim() === '') {
      setFound(null);

      return undefined;
    }
    const timer = setTimeout(() => items({ locale, search }).then(setFound, () => setFound([])), PAUSE);

    return () => clearTimeout(timer);
  }, [search, locale]);

  const change = (next) => {
    onChange(next.length === 0 ? null : textOf(next));
    onFinish?.();
  };
  const add = (row) => {
    setLabels({ ...labels, [row.sku.toLowerCase()]: row.label });
    change(withPart(parts, row.sku));
    setSearch('');
  };

  return h('div', { className: styles.set },
    parts.length === 0 ? null : h('ul', { className: styles.parts },
      ...parts.map((part) => {
        const label = labels[part.sku.toLowerCase()] ?? part.sku;

        return h('li', { key: part.sku },
          h(TextInput, { type: 'number', min: 1, max: 999, className: styles.units, 'aria-label': t('units_of', { name: label }), value: part.units, disabled, onChange: (event) => change(withUnits(parts, part.sku, event.target.value)) }),
          h('span', { className: styles.name }, label, h('small', null, part.sku)),
          disabled ? null : h(Button, { small: true, iconOnly: true, icon: 'trash', onClick: () => change(parts.filter((other) => other !== part)) }, t('remove', { name: label })));
      })),
    disabled ? null : h(SearchField, { id, label: t('search'), value: search, onChange: setSearch }),
    found === null ? null : h('ul', { className: styles.found, 'aria-label': t('found') },
      ...(found.length === 0 ? [h('li', { key: 'none', role: 'status' }, t('none'))] : found.map((row) => h('li', { key: row.sku },
        h('button', { type: 'button', onClick: () => add(row) }, row.label, h('small', null, row.sku)))))));
}
