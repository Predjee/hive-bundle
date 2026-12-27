import React from 'react';
import { observer } from 'mobx-react';
import { EmptyState } from '../../shared/ui';
import { plus, t } from './builderParts';
import { fieldRows, fieldsOf, selectedStep } from './builderState';
import FieldCard from './FieldCard';
import FieldPalette from './FieldPalette';
import classes from './builder.scss';

const h = React.createElement;
const PALETTE_ID = 'hive-palette';

/** The fields of the selected step, in the order the visitor sees them. */
export const FieldList = observer(function FieldList({ store, builder }) {
  const step = selectedStep(builder);
  const { catalog, statuses } = store.analysisOf(builder.steps);
  const rows = fieldRows(step, catalog);
  if (rows.length === 0) {
    return h(EmptyState, { title: t('no_fields_title'), text: store.readOnly ? null : t('no_fields') });
  }

  const fields = fieldsOf(step);

  return h('ul', { className: classes.fieldList }, rows.map((row, index) => h(FieldCard, {
    key: row.key,
    store,
    builder,
    row,
    field: fields[index],
    index,
    last: rows.length - 1,
    status: statuses.of(builder.selectedStep, index),
  })));
});

/** Opens the palette of field types under the list. */
export const AddField = observer(function AddField({ store, builder }) {
  if (store.readOnly) {
    return null;
  }

  const open = store.paletteOpen;

  return h(React.Fragment, null,
    h('button', {
      type: 'button',
      className: `${classes.add} ${classes.addField}`,
      'aria-expanded': open,
      'aria-controls': open ? PALETTE_ID : undefined,
      'data-hive-focus': 'add-field',
      onClick: store.fields.togglePalette,
    }, plus(18), t('add_field')),
    open
      ? h(FieldPalette, { id: PALETTE_ID, catalog: store.analysisOf(builder.steps).catalog, onSelect: store.fields.selectType, onClose: store.fields.closePalette })
      : null);
});
