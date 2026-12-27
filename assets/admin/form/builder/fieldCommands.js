// What the editor does to the fields of the selected step. Free of React and Sulu, like StepCommands.
import { addField, duplicateField, moveField, removeField, updateField } from './builderFields.js';
import { focusId, moveButtonAfter, positionAfterDelete } from './builderFocus.js';
import { conditionFieldTypes } from './conditionStatus.js';
import { fieldKeyAt, fieldLabelAt } from './builderPlaces.js';
import { fieldsOf, fieldTypeCatalog, selectedStep, stepTitle } from './builderState.js';
import { settingDefaults } from './settingDefaults.js';
import { fieldTypeSchema } from './settingsGroups.js';
import { moveWarnings } from './fieldDependents.js';
import { isSaved } from './fieldNames.js';
import { uuidV7 } from './uuid.js';

export default class FieldCommands {
  constructor(store) {
    this.store = store;
  }

  labelOf(step, index) {
    return fieldLabelAt(step, index) ?? this.store.t('untitled_field');
  }

  typeTitle(type) {
    return fieldTypeCatalog(this.store.types).find((candidate) => candidate.key === type)?.title ?? type;
  }

  /** What the site knows is named after the list it looks at, until the editor names it. */
  listLabel(field, source) {
    if (!conditionFieldTypes(this.store.types)[field?.type]?.lists) {
      return null;
    }
    // Sulu keeps the schema in MobX 4: `Array.from` accepts its arrays.
    const lists = Array.from(this.store.types?.step?.form?.fields?.types?.[field.type]?.form?.optionSource?.options?.values?.value ?? []);
    const isOwn = ![this.typeTitle(field.type), ...lists.map((list) => list.title)].includes(field.label);

    return isOwn ? null : lists.find((list) => list.name === source)?.title ?? null;
  }

  select(index, selected) {
    this.store.set({ selectedField: selected && this.store.builder.selectedRow === null ? null : index, selectedRow: null });
  }

  change = (key, value) => {
    const builder = this.store.builder;
    const field = fieldsOf(selectedStep(builder))[builder.selectedField];
    const follow = !isSaved(this.store.saved, field);
    const next = updateField(builder, builder.selectedField, key, value, follow);
    const label = key === 'optionSource' ? this.listLabel(field, value) : null;
    this.store.commit(label === null ? next : updateField(next, builder.selectedField, 'label', label, follow));
  };

  deselect = () => {
    const builder = this.store.builder;
    this.store.afterAction(focusId('field', fieldKeyAt(builder.steps, builder.selectedStep, builder.selectedField)));
    this.store.set({ selectedField: null, selectedRow: null });
  };

  togglePalette = () => this.store.set({ paletteOpen: !this.store.paletteOpen });

  closePalette = () => {
    this.store.afterAction('add-field');
    this.store.set({ paletteOpen: false });
  };

  selectType = (type) => {
    const title = this.typeTitle(type);
    const next = addField(this.store.builder, type, title, uuidV7(), settingDefaults(fieldTypeSchema(this.store.types, type)));
    this.store.afterAction(focusId('field', fieldKeyAt(next.steps, next.selectedStep, next.selectedField)), this.store.t('announce.field_added', { label: title }));
    this.store.set({ paletteOpen: false, moveWarning: null });
    this.store.finish(next);
  };

  /** `focus` is the move button used ('up' or 'down'), 'menu' for *Move to step*, or null for dragging. */
  move(from, to, focus = null) {
    const builder = this.store.builder;
    const next = moveField(builder, from, to);
    if (next === builder) {
      return;
    }

    const at = { step: next.selectedStep, field: next.selectedField };
    const label = this.labelOf(next.steps[at.step], at.field);
    const count = fieldsOf(next.steps[at.step]).length;
    const key = fieldKeyAt(next.steps, at.step, at.field);
    let target = null;
    if (focus === 'menu') {
      target = focusId('field', key);
    } else if (focus !== null) {
      target = focusId(`field-${moveButtonAfter(focus, at.field, count)}`, key);
    }
    this.store.afterAction(target, at.step === from.step
      ? this.store.t('announce.field_moved', { label, position: at.field + 1, count })
      : this.store.t('announce.field_moved_to_step', { label, step: stepTitle(next.steps[at.step]) || this.store.t('untitled_step') }));

    this.store.finish(next);
    const warnings = moveWarnings(next.steps, at, this.store.mailSettings, builder.steps[from.step]?.id ?? null);
    const show = warnings.dependents.length > 0 || warnings.sources.length > 0 || warnings.mail;
    this.store.set({ moveWarning: show ? { ...warnings, label } : null });
  }

  moveToStep(index, step) {
    this.move({ step: this.store.builder.selectedStep, field: index }, { step }, 'menu');
  }

  dismissWarning = () => this.store.set({ moveWarning: null });

  duplicate(index) {
    const builder = this.store.builder;
    const next = duplicateField(builder, index, uuidV7());
    this.store.afterAction(
      focusId('field', fieldKeyAt(next.steps, next.selectedStep, next.selectedField)),
      this.store.t('announce.field_duplicated', { label: this.labelOf(selectedStep(builder), index) }),
    );
    this.store.finish(next);
  }

  requestDelete(index) {
    this.store.set({ deleteField: index });
  }

  confirmDelete = () => {
    const { deleteField } = this.store;
    const builder = this.store.builder;
    const next = removeField(builder, deleteField);
    const position = positionAfterDelete(deleteField, fieldsOf(selectedStep(next)).length);
    this.store.afterAction(
      position === null ? 'add-field' : focusId('field', fieldKeyAt(next.steps, next.selectedStep, position)),
      this.store.t('announce.field_deleted', { label: this.labelOf(selectedStep(builder), deleteField) }),
    );
    this.store.set({ deleteField: null, moveWarning: null });
    this.store.finish(next);
  };

  cancelDelete = () => {
    const builder = this.store.builder;
    this.store.afterAction(focusId('field-delete', fieldKeyAt(builder.steps, builder.selectedStep, this.store.deleteField)));
    this.store.set({ deleteField: null });
  };

  requestNameChange(key, row) {
    this.store.set({ nameDialog: { key, row } });
  }

  confirmNameChange = () => {
    const { nameDialog, unlockedNames } = this.store;
    this.store.set({ nameDialog: null, unlockedNames: [...unlockedNames, nameDialog.key] });
  };

  cancelNameChange = () => this.store.set({ nameDialog: null });
}
