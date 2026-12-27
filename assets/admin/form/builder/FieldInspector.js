import React from 'react';
import { toJS } from 'mobx';
import { observer } from 'mobx-react';
import { t } from './builderParts';
import { rowFieldTypeSchema } from './builderRows';
import { fieldRows, fieldsOf, fieldTypeCatalog, rowFieldRows, rowFieldsOf, selectedStep } from './builderState';
import FieldNameSetting from './FieldNameSetting';
import { isNameLocked, isSaved } from './fieldNames';
import FieldSettings from './FieldSettings';
import { fieldTypeSchema } from './settingsGroups';

const h = React.createElement;

// A row field has no uuid; it is unlocked by its position in the group, so typing a new name keeps it unlocked.
function nameSetting(store, field, rowIndex, error, onChange) {
  const rowField = rowIndex === null ? null : rowFieldsOf(field)[rowIndex];
  const target = rowField ?? field;
  const key = rowIndex === null ? String(field?.id) : `${field?.id}/${rowIndex}`;
  const locked = isNameLocked(store.usage, store.saved, field, rowField) && !store.unlockedNames.includes(key);

  return h(FieldNameSetting, {
    id: `hive-builder-name-${key}`,
    name: typeof target?.name === 'string' ? target.name : '',
    locked,
    error,
    onChange,
    onFinish: store.finishEditing,
    onChangeAnyway: () => store.fields.requestNameChange(key, rowIndex),
  });
}

// What every settings panel shares: the form context, money and the read-only state.
function shared(store) {
  const { data, formInspector, router, showAllErrors } = store.props;

  return {
    data,
    formInspector,
    router,
    showAllErrors,
    currency: store.currency,
    sellsToBusinesses: store.props.schemaOptions?.sellsToBusinesses?.value === true,
    locale: store.locale,
    onFinish: store.finishField,
    disabled: store.readOnly,
  };
}

export const FieldSettingsPanel = observer(function FieldSettingsPanel({ store, builder }) {
  const { dataPath, error, schemaPath, types } = store.props;
  const stepIndex = builder.selectedStep;
  const fieldIndex = builder.selectedField;
  const field = fieldsOf(selectedStep(builder))[fieldIndex];
  const row = fieldRows(selectedStep(builder), fieldTypeCatalog(types))[fieldIndex];
  const errors = toJS(error)?.[stepIndex]?.fields?.[fieldIndex];

  return h(FieldSettings, {
    ...shared(store),
    key: row.key,
    field,
    type: row,
    notice: store.priceNotice(field?.type, isSaved(store.saved, field)),
    schema: fieldTypeSchema(types, field?.type),
    schemaPath: `${schemaPath}/types/step/form/fields/types/${field?.type}/form`,
    dataPath: `${dataPath}/${stepIndex}/fields/${fieldIndex}`,
    error: errors,
    nameSetting: nameSetting(store, field, null, errors?.name, (value) => store.fields.change('name', value)),
    onChange: store.fields.change,
    onBack: store.fields.deselect,
  });
});

export const RowFieldSettingsPanel = observer(function RowFieldSettingsPanel({ store, builder }) {
  const { dataPath, error, schemaPath, types } = store.props;
  const stepIndex = builder.selectedStep;
  const fieldIndex = builder.selectedField;
  const rowIndex = builder.selectedRow;
  const group = fieldsOf(selectedStep(builder))[fieldIndex];
  const rowField = rowFieldsOf(group)[rowIndex];
  const errors = toJS(error)?.[stepIndex]?.fields?.[fieldIndex]?.rowFields?.[rowIndex];

  return h(FieldSettings, {
    ...shared(store),
    key: `${fieldIndex}-${rowIndex}`,
    field: rowField,
    type: rowFieldRows(group, fieldTypeCatalog(types))[rowIndex],
    backLabel: t('back_to_group'),
    notice: store.priceNotice(rowField?.type, isSaved(store.saved, group, rowField)),
    schema: rowFieldTypeSchema(types, group?.type, rowField?.type),
    schemaPath: `${schemaPath}/types/step/form/fields/types/${group?.type}/form/rowFields/types/${rowField?.type}/form`,
    dataPath: `${dataPath}/${stepIndex}/fields/${fieldIndex}/rowFields/${rowIndex}`,
    error: errors,
    nameSetting: nameSetting(store, group, rowIndex, errors?.name, (value) => store.rows.change('name', value)),
    onChange: store.rows.change,
    onBack: store.rows.deselect,
  });
});
