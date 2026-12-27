import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Select } from '../../shared/ui';
import { columnChoices } from './transferModel';
import styles from './ImportView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.transfer.${key}`, parameters);

/** Per column of the file: its header, an example and the catalogue column it fills in. */
export default function ImportMapping({ preview, mapping, onChange }) {
  const choices = columnChoices(preview.columns, t('skip'));

  return h('table', { className: styles.mapping },
    h('thead', null, h('tr', null,
      h('th', { scope: 'col' }, t('file_column')),
      h('th', { scope: 'col' }, t('sample')),
      h('th', { scope: 'col' }, t('catalogue_column')))),
    h('tbody', null, preview.headers.map((header, index) => h('tr', { key: index },
      h('th', { scope: 'row' }, header),
      h('td', { className: styles.sample }, preview.sample[0]?.[index] ?? ''),
      h('td', null, h(Select, {
        'aria-label': `${t('catalogue_column')}: ${header}`,
        value: mapping[index] ?? '',
        items: choices,
        onChange: (key) => onChange(index, key),
      }))))));
}
