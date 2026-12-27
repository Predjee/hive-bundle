import React from 'react';
import { fieldRegistry } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { inheritedValue } from '../brand/inheritedValue';
import ChoiceCards from '../ui/ChoiceCards';
import { classNames } from '../ui/components';
import { FieldLabel, Hint } from '../ui/Field';
import InheritedValue from '../ui/InheritedValue';
import Note from '../ui/Note';
import PillChoices from '../ui/PillChoices';
import Switch from '../ui/Switch';
import { choicesOf, isSwitch, switchValue, toSchemaOptions } from './fieldModel';
import styles from './SettingsField.scss';

const h = React.createElement;

const fieldId = (name) => `yh-field-${name.replace(/[^A-Za-z0-9_-]/g, '-')}`;

/** As Sulu's Field shows them. */
function clientErrorText(error) {
  if (!error || Array.isArray(error) || typeof error.keyword !== 'string' || error.keyword === 'const') {
    return null;
  }

  return translate(`sulu_admin.error_${error.keyword.toLowerCase()}`);
}

/** Clicking the label toggles too; the help sits under the label. */
function SwitchControl({ id, field, value, disabled, helpId, describedBy, onChange }) {
  const labelId = `${id}-label`;
  const toggle = switchValue(field, value);

  return h('div', { className: styles.switchRow },
    h(Switch, { id, checked: toggle.checked, disabled, labelId, describedBy, onChange: (checked) => onChange(toggle.valueOf(checked)) }),
    h('span', { className: styles.switchText, onClick: () => !disabled && onChange(toggle.valueOf(!toggle.checked)) },
      h('strong', { id: labelId }, field.label),
      field.help ? h(Hint, { id: helpId, className: styles.switchHint }, field.help) : null));
}

/** A cell of the document's twelve-column grid, as wide as the field asks. */
function FieldCell({ field, dependent, children }) {
  const span = Math.min(12, Math.max(1, field.width || 12));

  return h('div', { className: classNames(styles.field, dependent && styles.dependent), style: { '--hive-field-span': span }, 'data-field': field.name }, children);
}

/** A field type from Sulu's registry, in a cell with its label, help and what follows; nothing for an unknown type. */
function SuluControl({ field, suluEntry, formStore, formInspector, router, disabled, error, id, describedBy, cell, help, after, finish }) {
  let FieldType;
  try {
    FieldType = fieldRegistry.get(field.type);
  } catch {
    return null;
  }

  return cell(
    field.label ? h(FieldLabel, { htmlFor: `/${field.name}` }, field.label, field.required ? ' *' : null) : null,
    h('div', { id: `${id}-control`, 'aria-describedby': describedBy },
      h(FieldType, {
        data: formStore.data,
        dataPath: `/${field.name}`,
        defaultType: suluEntry?.defaultType ?? field.defaultType ?? undefined,
        disabled,
        error,
        fieldTypeOptions: fieldRegistry.getOptions(field.type),
        formInspector,
        label: field.label || field.name,
        onChange: (next, context) => !disabled && formStore.change(field.name, next, context),
        onFinish: finish,
        onFocus: () => {},
        onSuccess: undefined,
        router,
        schemaOptions: suluEntry?.options ?? toSchemaOptions(field.options),
        schemaPath: `/${field.name}`,
        showAllErrors: true,
        types: suluEntry?.types,
        value: formStore.data[field.name],
      })),
    help,
    ...after);
}

/** Read-only fields stay visible and say nothing they cannot do. */
export default function SettingsField({ field, suluEntry, formStore, formInspector, router, disabled, dependent, error, serverError, note, Addon, onFinish }) {
  const id = fieldId(field.name);
  const helpId = field.help ? `${id}-help` : undefined;
  const errorText = serverError ?? clientErrorText(error);
  const errorId = errorText ? `${id}-error` : undefined;
  const noteId = note ? `${id}-note` : undefined;
  const value = formStore.data[field.name];
  const inherited = inheritedValue(field, formStore.data, choicesOf(field, suluEntry));
  const inheritedId = inherited ? `${id}-inherited` : undefined;
  const describedBy = [helpId, inheritedId, errorId, noteId].filter(Boolean).join(' ') || undefined;
  const finish = () => {
    formStore.finishField(`/${field.name}`);
    // As Sulu's own Form does: without it the errors of the first load stay, also on fields filled in since.
    formStore.validate();
    onFinish?.(field.name);
  };
  const change = (next) => {
    formStore.change(field.name, next);
    finish();
  };
  const cell = (...children) => h(FieldCell, { field, dependent }, ...children);
  const help = field.help ? h(Hint, { id: helpId }, field.help) : null;
  const errorLine = errorText ? h('p', { id: errorId, className: styles.error, 'data-field-error': '' }, errorText) : null;
  const after = [
    inherited
      ? h(InheritedValue, { key: 'inherited', id: inheritedId, label: translate(inherited.source ?? 'yiggle_hive.brand.house_style.inherited.website'), value: inherited.text, swatch: inherited.swatch })
      : null,
    errorLine,
    note ? h(Note, { key: 'note', id: noteId, tone: note.tone }, translate(note.key, note.parameters)) : null,
    Addon ? h(Addon, { key: 'addon', formStore, router, value }) : null,
  ];

  if (isSwitch(field)) {
    return cell(
      h(SwitchControl, { id, field, value, disabled, helpId, describedBy, onChange: change }),
      ...after);
  }

  if (field.options?.display === 'cards') {
    return cell(
      h(ChoiceCards, { name: field.name, legend: field.label, value, choices: choicesOf(field, suluEntry), disabled, describedBy, onChange: change }),
      help,
      ...after);
  }

  if (field.options?.display === 'pills') {
    return cell(
      h(PillChoices, { name: field.name, legend: field.label, value, choices: choicesOf(field, suluEntry), disabled, onChange: change }),
      help,
      ...after);
  }

  return h(SuluControl, { field, suluEntry, formStore, formInspector, router, disabled, error, id, describedBy, cell, help, after, finish });
}

