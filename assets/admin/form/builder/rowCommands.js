// What the editor does to the fields inside a repeatable group. Free of React and Sulu, like StepCommands.
import { focusId, moveButtonAfter, positionAfterDelete } from './builderFocus.js';
import { fieldKeyAt, rowKeyAt, rowLabelAt } from './builderPlaces.js';
import {
  addRowField, duplicateRowField, moveRowField, removeRowField, rowFieldTypeSchema, updateRowField,
} from './builderRows.js';
import { fieldsOf, fieldTypeCatalog, rowFieldsOf, selectedStep } from './builderState.js';
import { isSaved } from './fieldNames.js';
import { settingDefaults } from './settingDefaults.js';

export default class RowCommands {
  constructor(store) {
    this.store = store;
  }

  labelOf(group, row) {
    return rowLabelAt(group, row) ?? this.store.t('untitled_field');
  }

  select(field, row, selected) {
    this.store.set({ selectedField: field, selectedRow: selected ? null : row });
  }

  change = (key, value) => {
    const builder = this.store.builder;
    const group = fieldsOf(selectedStep(builder))[builder.selectedField];
    const follow = !isSaved(this.store.saved, group, rowFieldsOf(group)[builder.selectedRow]);
    this.store.commit(updateRowField(builder, builder.selectedRow, key, value, follow));
  };

  deselect = () => {
    const builder = this.store.builder;
    this.store.afterAction(focusId('row', rowKeyAt(builder.steps, builder.selectedStep, builder.selectedField, builder.selectedRow)));
    this.store.set({ selectedRow: null });
  };

  togglePalette(field) {
    this.store.set({ rowPalette: this.store.rowPalette === field ? null : field });
  }

  closePalette = () => {
    const field = this.store.rowPalette;
    const builder = this.store.builder;
    this.store.afterAction(focusId('add-row', fieldKeyAt(builder.steps, builder.selectedStep, field)));
    this.store.set({ rowPalette: null });
  };

  rowSchema(field, type) {
    return rowFieldTypeSchema(this.store.types, fieldsOf(selectedStep(this.store.builder))[field]?.type, type);
  }

  selectType(field, type) {
    const title = fieldTypeCatalog(this.store.types).find((candidate) => candidate.key === type)?.title ?? type;
    const next = addRowField(this.store.groupState(field), type, title, settingDefaults(this.rowSchema(field, type)));
    this.store.afterAction(focusId('row', rowKeyAt(next.steps, next.selectedStep, field, next.selectedRow)), this.store.t('announce.field_added', { label: title }));
    this.store.set({ rowPalette: null });
    this.store.finishRow(next);
  }

  move(field, from, to, direction) {
    const state = this.store.groupState(field);
    const next = moveRowField(state, from, to);
    if (next === state) {
      return;
    }

    const group = fieldsOf(selectedStep(next))[field];
    const count = rowFieldsOf(group).length;
    this.store.afterAction(
      focusId(`row-${moveButtonAfter(direction, to, count)}`, rowKeyAt(next.steps, next.selectedStep, field, to)),
      this.store.t('announce.field_moved', { label: this.labelOf(group, to), position: to + 1, count }),
    );
    this.store.finishRow(next);
  }

  duplicate(field, row) {
    const next = duplicateRowField(this.store.groupState(field), row);
    const group = fieldsOf(selectedStep(next))[field];
    this.store.afterAction(focusId('row', rowKeyAt(next.steps, next.selectedStep, field, next.selectedRow)), this.store.t('announce.field_duplicated', { label: this.labelOf(group, row) }));
    this.store.finishRow(next);
  }

  requestDelete(field, row) {
    this.store.set({ deleteRow: { field, row } });
  }

  confirmDelete = () => {
    const { deleteRow } = this.store;
    const state = this.store.groupState(deleteRow.field);
    const label = this.labelOf(fieldsOf(selectedStep(state))[deleteRow.field], deleteRow.row);
    const next = removeRowField(state, deleteRow.row);
    const remaining = rowFieldsOf(fieldsOf(selectedStep(next))[deleteRow.field]).length;
    const position = positionAfterDelete(deleteRow.row, remaining);
    this.store.afterAction(
      position === null
        ? focusId('add-row', fieldKeyAt(next.steps, next.selectedStep, deleteRow.field))
        : focusId('row', rowKeyAt(next.steps, next.selectedStep, deleteRow.field, position)),
      this.store.t('announce.field_deleted', { label }),
    );
    this.store.set({ deleteRow: null });
    this.store.finishRow(next);
  };

  cancelDelete = () => {
    const { deleteRow } = this.store;
    const builder = this.store.builder;
    this.store.afterAction(focusId('row-delete', rowKeyAt(builder.steps, builder.selectedStep, deleteRow.field, deleteRow.row)));
    this.store.set({ deleteRow: null });
  };
}
