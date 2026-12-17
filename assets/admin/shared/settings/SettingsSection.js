import React from 'react';
import { observer } from 'mobx-react';
import { classNames } from '../ui';
import SettingsField from './SettingsField';
import { isDisabled, isVisible, sectionId } from './documentModel';
import { suluEntryOf } from './fieldModel';
import styles from './SettingsDocument.scss';

const h = React.createElement;

/** One section of a settings document with its visible fields; nothing when none is visible. */
function SettingsSection({
  section, index, data, evaluate, readOnly, notes, addons, errors, serverError, formStore, formInspector, router, onFinish,
}) {
  const visible = section.fields.filter((field) => isVisible(field, data, evaluate));
  if (visible.length === 0) {
    return null;
  }
  const id = sectionId(section, index);
  const headingId = `${id}-title`;

  return h('section', {
    id,
    className: classNames(styles.section, section.technical && styles.technical),
    'data-settings-section': '',
    'aria-labelledby': section.title ? headingId : undefined,
  },
  section.title ? h('h2', { id: headingId, tabIndex: -1 }, section.title) : null,
  section.help ? h('p', { className: styles.lead }, section.help) : null,
  h('div', { className: styles.fields }, visible.map((field) => h(SettingsField, {
    key: field.name,
    field,
    suluEntry: suluEntryOf(formStore.schema, field.name),
    formStore,
    formInspector,
    router,
    disabled: readOnly || isDisabled(field, data, evaluate),
    dependent: typeof field.visibleCondition === 'string' && field.visibleCondition !== '',
    error: errors[field.name],
    onFinish,
    serverError: serverError?.field === field.name ? serverError.message : null,
    note: readOnly ? null : notes[field.name] ?? null,
    Addon: addons[field.name] ?? null,
  }))));
}

export default observer(SettingsSection);
