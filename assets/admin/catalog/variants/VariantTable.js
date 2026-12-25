import React, { useState } from 'react';
import { isArrayLike, toJS } from 'mobx';
import { fieldRegistry } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Hint, Switch, TextInput } from '../../shared/ui';
import { addedColumns, addedValueOf, countsStock, isLocked, isSourced, stockOf, variantName, withChange } from './variantTableModel';
import styles from './VariantTable.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.variants.${key}`, parameters);

function StockInput({ id, label, stock, disabled, onChange }) {
  const [text, setText] = useState(stock === null || stock === undefined ? '' : String(stock));
  const invalid = stockOf(text) === undefined;

  return h(TextInput, {
    id,
    inputMode: 'numeric',
    className: styles.stock,
    value: text,
    disabled,
    placeholder: t('not_counted'),
    'aria-label': label,
    'aria-invalid': invalid ? 'true' : undefined,
    onChange: (event) => setText(event.target.value),
    onBlur: () => !invalid && onChange(stockOf(text)),
  });
}

function AddedInput({ column, value, label, disabled, onChange }) {
  const [text, setText] = useState(value === null || value === undefined ? '' : String(value));

  return h(TextInput, {
    className: styles.stock,
    value: text,
    disabled,
    placeholder: t('as_product'),
    'aria-label': label,
    onChange: (event) => setText(event.target.value),
    onBlur: () => onChange(addedValueOf(column, text)),
  });
}

function VariantRow({ variant, index, name, columns, disabled, sourced, counted, stockLocked, onChange }) {
  const id = `hive-variant-${index}`;

  return h('tr', null,
    h('th', { scope: 'row', id: `${id}-name` }, name),
    h('td', null, h(TextInput, {
      value: variant.sku ?? '', disabled: disabled || sourced, 'aria-label': t('sku_of', { name }), onChange: (event) => onChange(index, 'sku', event.target.value),
    })),
    !counted ? null : h('td', null, h(StockInput, { id: `${id}-stock`, label: t('stock_of', { name }), stock: variant.stock, disabled: disabled || stockLocked, onChange: (stock) => onChange(index, 'stock', stock) })),
    columns.map((column) => h('td', { key: column.name }, h(AddedInput, {
      column, value: variant[column.name], label: t('field_of', { field: column.label, name }), disabled: disabled || column.locked, onChange: (value) => onChange(index, column.name, value),
    }))),
    h('td', null, h(Switch, { id: `${id}-active`, checked: variant.enabled !== false, disabled: disabled || sourced, labelId: `${id}-name`, onChange: (on) => onChange(index, 'enabled', on) })));
}

/**
 * A product's variants as a table: their values, article number, stock, what other slices add (the field's `columns`)
 * and whether they are offered, edited in place.
 * What else a variant holds is edited in Sulu's blocks under *Details per variant*, on the same value.
 */
export default function VariantTable(props) {
  const { value, types, defaultType, schemaOptions, disabled, onChange, onFinish } = props;
  const [details, setDetails] = useState(false);
  // Sulu hands over observable arrays, which Array.isArray does not take for arrays.
  const variants = isArrayLike(value) ? toJS(value) : [];
  const form = toJS(types?.[defaultType]?.form ?? {});
  const axes = toJS(schemaOptions?.axes?.value ?? []).map((axis) => axis.name);
  const columns = addedColumns(form, toJS(schemaOptions?.columns?.value ?? []).map((column) => column.name));
  const words = { yes: t('yes'), no: t('no'), none: '–' };
  const change = (index, field, next) => {
    onChange(withChange(variants, index, field, next));
    onFinish?.();
  };
  const Blocks = fieldRegistry.get('block');

  return h('div', { className: styles.table },
    variants.length === 0 ? h(Hint, null, t('none_yet')) : h('table', null,
      h('thead', null, h('tr', null,
        h('th', { scope: 'col' }, t('values')),
        h('th', { scope: 'col' }, t('sku')),
        !countsStock(form) ? null : h('th', { scope: 'col' }, t('stock')),
        columns.map((column) => h('th', { key: column.name, scope: 'col' }, column.label)),
        h('th', { scope: 'col' }, t('active')))),
      h('tbody', null, variants.map((variant, index) => h(VariantRow, {
        key: variant.id ?? `new-${index}`, variant, index, name: variantName(form, axes, variant, words), columns, disabled, sourced: isSourced(form), counted: countsStock(form), stockLocked: isLocked(form, 'stock'), onChange: change,
      })))),
    h(Button, { small: true, 'aria-expanded': details ? 'true' : 'false', onClick: () => setDetails(!details) }, details ? t('hide_details') : t('show_details')),
    details ? h('div', { className: styles.details }, h(Blocks, props)) : null);
}
