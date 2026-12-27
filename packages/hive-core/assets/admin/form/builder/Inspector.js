import React from 'react';
import { toJS } from 'mobx';
import { observer } from 'mobx-react';
import { Form, Input } from 'sulu-admin-bundle/components';
// Sulu does not re-export TextArea from its components index.
import TextArea from 'sulu-admin-bundle/components/TextArea';
import { Renderer } from 'sulu-admin-bundle/containers';
import { EmptyState, SectionHeader } from '../../shared/ui';
import { stepName, t } from './builderParts';
import { fieldLabelAt, rowLabelAt } from './builderPlaces';
import { fieldsOf, selectedStep } from './builderState';
import { FieldSettingsPanel, RowFieldSettingsPanel } from './FieldInspector';
import { readOnlyGroup } from './readOnlyGroup';
import classes from './builder.scss';

const h = React.createElement;
const TITLE_ID = 'hive-builder-step-title';
const INSTRUCTION_ID = 'hive-builder-step-instruction';
const VISIBILITY_ID = 'hive-builder-step-visibility';

function SettingsHeader({ builder }) {
  const step = selectedStep(builder);
  const group = builder.selectedField === null ? null : fieldsOf(step)[builder.selectedField];
  const fieldName = () => fieldLabelAt(step, builder.selectedField) ?? t('untitled_field');
  let context = t('settings_of.step', { number: builder.selectedStep + 1 });
  let name = stepName(step);
  if (group && builder.selectedRow !== null) {
    context = t('settings_of.row_field', { group: fieldName() });
    name = rowLabelAt(group, builder.selectedRow) ?? t('untitled_field');
  } else if (group) {
    context = t('settings_of.field');
    name = fieldName();
  }

  return h('h3', { id: 'hive-builder-settings', className: classes.inspectorHeader },
    h('span', { className: classes.eyebrow }, context),
    h('span', { className: classes.inspectorTitle }, name));
}

function StepConditions({ store, builder }) {
  const { data, dataPath, error, formInspector, router, schemaPath, showAllErrors, types } = store.props;
  const schema = types?.step?.form?.conditions;
  if (!schema) {
    return null;
  }

  const index = builder.selectedStep;

  return h('section', { 'aria-labelledby': VISIBILITY_ID, className: classes.settingsGroup },
    h(SectionHeader, { id: VISIBILITY_ID, title: t('settings_group.visibility') }),
    h(Renderer, {
      key: selectedStep(builder)?.id || `index-${index}`,
      data,
      dataPath: `${dataPath}/${index}`,
      errors: toJS(error)?.[index] ?? undefined,
      formInspector,
      onChange: store.steps.changeConditions,
      onFieldFinish: store.finishField,
      onSuccess: undefined,
      router,
      schema: { conditions: { ...schema, colSpan: 12 } },
      schemaPath: `${schemaPath}/types/step/form`,
      showAllErrors,
      value: selectedStep(builder),
    }));
}

function StepSettings({ store, builder, step }) {
  const titleError = store.stepTitleHasError(builder.selectedStep);

  return h('div', { 'data-hive-focus': 'step-settings', className: classes.settings }, readOnlyGroup(store.readOnly, h(Form, null,
    h(Form.Field, { id: TITLE_ID, label: t('step_title'), required: true, error: titleError ? t('step_title_required') : undefined },
      h(Input, {
        id: TITLE_ID,
        value: typeof step.title === 'string' ? step.title : '',
        valid: !titleError,
        onChange: (value) => store.steps.change('title', value),
        onBlur: store.finishEditing,
      })),
    h(Form.Field, { id: INSTRUCTION_ID, label: t('step_instruction') },
      h(TextArea, {
        id: INSTRUCTION_ID,
        value: typeof step.stepInstruction === 'string' ? step.stepInstruction : '',
        onChange: (value) => store.steps.change('stepInstruction', value),
        onBlur: store.finishEditing,
      })),
  ), h(StepConditions, { store, builder })));
}

function Settings({ store, builder }) {
  const step = selectedStep(builder);
  if (!step) {
    return h(EmptyState, { title: t('settings_empty') });
  }
  if (builder.selectedRow !== null) {
    return h(RowFieldSettingsPanel, { store, builder });
  }
  if (builder.selectedField !== null) {
    return h(FieldSettingsPanel, { store, builder });
  }

  return h(StepSettings, { store, builder, step });
}

/** The settings of what is selected: the step, a field, or a field inside a group. */
function Inspector({ store, builder }) {
  return h('section', { 'aria-labelledby': 'hive-builder-settings', className: classes.inspector },
    h('div', { className: classes.inspectorInner },
      h(SettingsHeader, { builder }),
      h(Settings, { store, builder })));
}

export default observer(Inspector);
