import React from 'react';
import { TextInput } from '../shared/ui/Field';
import styles from './ReturnedGoods.scss';

const h = React.createElement;

/** The goods with a number per column: `{ key, label, value(line), most(line), onChange(line, value) }`. */
export default function ReturnedGoods({ goods, columns, of }) {
  return h('table', { className: styles.goods },
    h('thead', null, h('tr', null, h('th', { scope: 'col' }), ...columns.map((column) => h('th', { key: column.key, scope: 'col' }, column.label)))),
    h('tbody', null, ...goods.map((line) => h('tr', { key: line.id },
      h('th', { scope: 'row' }, line.label, h('small', null, [of(line), line.number].filter(Boolean).join(' · '))),
      ...columns.map((column) => h('td', { key: column.key },
        h(TextInput, {
          id: `hive-return-${column.key}-${line.id}`,
          type: 'number',
          'aria-label': `${column.label}: ${line.label}`,
          min: 0,
          max: column.most(line),
          className: styles.units,
          value: column.value(line),
          onChange: (event) => column.onChange(line, event.target.value),
        })))))));
}
