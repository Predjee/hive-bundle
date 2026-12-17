import React from 'react';
import { observer } from 'mobx-react';
import { Button } from 'sulu-admin-bundle/components';
import { buttonAttributes } from '../../shared/ui';
import { focusId, itemKey } from './builderFocus';
import { iconButton, plus, t } from './builderParts';
import { rowFieldsSchema, rowTypeCatalog } from './builderRows';
import { fieldsOf, rowFieldRows, rowFieldsOf, selectedStep } from './builderState';
import { conditionBadges, factsOf } from './builderText';
import { FieldTile } from './BuilderVisuals';
import FieldPalette from './FieldPalette';
import classes from './builder.scss';

const h = React.createElement;

function RowField({ store, builder, row, rowField, fieldIndex, rowIndex, last, groupKey, status }) {
  const selected = builder.selectedField === fieldIndex && builder.selectedRow === rowIndex;
  const label = row.label || t('untitled_field');
  const key = `${groupKey}/${row.key}`;

  return h('li', { className: `${classes.field} ${classes.fieldNested}`, 'data-selected': selected ? '' : undefined },
    h('div', { className: classes.fieldRow },
      h('button', {
        type: 'button',
        'aria-current': selected ? 'true' : undefined,
        'data-hive-focus': focusId('row', key),
        title: label,
        onClick: () => store.rows.select(fieldIndex, rowIndex, selected),
        className: classes.fieldButton,
      },
      h(FieldTile, { icon: row.icon, category: row.category, size: 30 }),
      h('span', { className: classes.fieldText },
        h('span', { className: classes.fieldLabel }, label),
        h('span', { className: classes.fieldType }, [row.typeLabel, ...factsOf(rowField, store.currency, store.locale)].join(' · ')),
        conditionBadges(status, store.locale))),
      store.readOnly ? null : h('span', { className: classes.actions },
        iconButton('chevronUp', t('move_up', { title: label }), () => store.rows.move(fieldIndex, rowIndex, rowIndex - 1, 'up'), rowIndex === 0, focusId('row-up', key)),
        iconButton('chevronDown', t('move_down', { title: label }), () => store.rows.move(fieldIndex, rowIndex, rowIndex + 1, 'down'), rowIndex === last, focusId('row-down', key)))),
    selected && !store.readOnly
      ? h('div', { role: 'toolbar', 'aria-label': t('field_actions', { label }), className: classes.fieldToolbar },
        h(Button, { skin: 'link', icon: 'su-copy', onClick: () => store.rows.duplicate(fieldIndex, rowIndex) }, t('duplicate_field')),
        h(Button, { skin: 'link', icon: 'su-trash-alt', buttonRef: buttonAttributes({ 'data-hive-focus': focusId('row-delete', key) }), onClick: () => store.rows.requestDelete(fieldIndex, rowIndex) }, t('delete_field')))
      : null,
  );
}

/** The fields inside a repeatable group, with their own palette. */
function RowFields({ store, builder, fieldIndex, groupLabel }) {
  const group = fieldsOf(selectedStep(builder))[fieldIndex];
  if (!rowFieldsSchema(store.types, group?.type)) {
    return null;
  }

  const { catalog, statuses } = store.analysisOf(builder.steps);
  const rows = rowFieldRows(group, catalog);
  const rowFields = rowFieldsOf(group);
  const paletteOpen = store.rowPalette === fieldIndex;
  const headingId = `hive-builder-row-fields-${fieldIndex}`;
  const paletteId = `hive-palette-row-${fieldIndex}`;
  const groupKey = itemKey(group, fieldIndex);
  const rowField = (row, rowIndex) => h(RowField, {
    key: row.key, store, builder, row, rowField: rowFields[rowIndex], fieldIndex, rowIndex, last: rows.length - 1, groupKey, status: statuses.of(builder.selectedStep, fieldIndex, rowIndex),
  });

  return h('div', { role: 'group', 'aria-labelledby': headingId, className: classes.group },
    h('h4', { id: headingId, className: classes.groupHeading }, t('row_fields', { label: groupLabel })),
    rows.length === 0 ? h('p', { className: classes.groupEmpty }, t('no_row_fields')) : h('ul', { className: classes.fieldList }, rows.map(rowField)),
    store.readOnly ? null : h('button', {
      type: 'button',
      className: `${classes.add} ${classes.addRow}`,
      'aria-expanded': paletteOpen,
      'aria-controls': paletteOpen ? paletteId : undefined,
      'data-hive-focus': focusId('add-row', groupKey),
      onClick: () => store.rows.togglePalette(fieldIndex),
    }, plus(14), t('add_row_field')),
    paletteOpen && !store.readOnly
      ? h(FieldPalette, {
        id: paletteId,
        nested: true,
        catalog: rowTypeCatalog(catalog, store.types, group.type),
        onSelect: (type) => store.rows.selectType(fieldIndex, type),
        onClose: store.rows.closePalette,
      })
      : null,
  );
}

export default observer(RowFields);
