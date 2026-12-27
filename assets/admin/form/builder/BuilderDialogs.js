import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Dialog } from '../../shared/ui';
import { fieldDeleteImpact } from './fieldDependents';
import { labelList, stepName, t } from './builderParts';
import { rowFieldDeleteImpact } from './builderRows';
import { fieldRows, fieldsOf, rowFieldRows, selectedStep, stepDeleteImpact } from './builderState';
import { submissionsOf } from './fieldNames';

const h = React.createElement;
const NO_IMPACT = { dependents: [], mails: [], prefill: '' };

const DELETE_TEXTS = {
  conditions: 'delete_field_dialog_conditions', mails: 'delete_field_dialog_mails', prefill: 'delete_field_dialog_prefill',
};
const RENAME_TEXTS = {
  conditions: 'field_name_dialog_conditions', mails: 'field_name_dialog_mails', prefill: 'field_name_dialog_prefill',
};

// What else uses a field: conditions, mails and the prefill link.
const impactLines = (impact, texts) => [
  impact.dependents.length > 0 ? h('div', { key: 'dependents' }, h('p', null, t(texts.conditions)), labelList(impact.dependents)) : null,
  impact.mails.length > 0 ? h('div', { key: 'mails' }, h('p', null, t(texts.mails)), labelList(impact.mails.map((kind) => t(`mail_kind.${kind}`)))) : null,
  impact.prefill !== '' ? h('p', { key: 'prefill' }, t(texts.prefill, { name: impact.prefill })) : null,
];

const deleteDialog = (open, title, onConfirm, onCancel, ...children) => h(Dialog, {
  open,
  title,
  confirmText: translate('sulu_admin.delete'),
  cancelText: translate('sulu_admin.cancel'),
  onConfirm,
  onCancel,
}, ...children);

function StepDeleteDialog({ store, builder }) {
  const { deleteIndex } = store;
  const step = deleteIndex === null ? null : builder.steps[deleteIndex];
  const impact = step ? stepDeleteImpact(builder.steps, deleteIndex) : { fields: 0, dependents: [] };

  return deleteDialog(step !== null, t('delete_dialog_title', { title: stepName(step) }), store.steps.confirmDelete, store.steps.cancelDelete,
    h('p', null, t('delete_dialog_fields', { count: impact.fields })),
    impact.dependents.length > 0 ? h('div', null, h('p', null, t('delete_dialog_conditions')), labelList(impact.dependents)) : null);
}

function FieldDeleteDialog({ store, builder }) {
  const index = store.deleteField;
  const field = index === null ? null : (fieldRows(selectedStep(builder), [])[index] ?? null);
  const impact = field ? fieldDeleteImpact(builder.steps, { step: builder.selectedStep, field: index }, store.mailSettings) : NO_IMPACT;

  return deleteDialog(field !== null, t('delete_field_dialog_title', { label: field?.label || t('untitled_field') }), store.fields.confirmDelete, store.fields.cancelDelete,
    h('p', null, t('delete_field_dialog_text')),
    ...impactLines(impact, DELETE_TEXTS));
}

function RowDeleteDialog({ store, builder }) {
  const { deleteRow } = store;
  const group = deleteRow === null ? null : fieldsOf(selectedStep(builder))[deleteRow.field];
  const rowField = deleteRow === null ? null : (rowFieldRows(group, [])[deleteRow.row] ?? null);
  const dependents = rowField ? rowFieldDeleteImpact(group, deleteRow.row) : [];

  return deleteDialog(rowField !== null, t('delete_field_dialog_title', { label: rowField?.label || t('untitled_field') }), store.rows.confirmDelete, store.rows.cancelDelete,
    h('p', null, t('delete_row_field_dialog_text')),
    dependents.length > 0 ? h('div', null, h('p', null, t('delete_field_dialog_conditions')), labelList(dependents)) : null);
}

/** Before a stored name may change: what the old name is used for. */
function NameDialog({ store, builder }) {
  const { nameDialog, usage } = store;
  const step = selectedStep(builder);
  const field = nameDialog === null ? null : (fieldsOf(step)[builder.selectedField] ?? null);
  const row = nameDialog?.row ?? null;
  const label = (row === null ? fieldRows(step, [])[builder.selectedField]?.label : rowFieldRows(field, [])[row]?.label) || t('untitled_field');
  const impact = field === null || row !== null
    ? { ...NO_IMPACT, dependents: field && row !== null ? rowFieldDeleteImpact(field, row) : [] }
    : fieldDeleteImpact(builder.steps, { step: builder.selectedStep, field: builder.selectedField }, store.mailSettings);
  const webhooks = usage?.webhooks ?? 0;

  return h(Dialog, {
    open: field !== null,
    title: t('field_name_dialog_title', { label }),
    confirmText: t('field_name_dialog_confirm'),
    cancelText: translate('sulu_admin.cancel'),
    onConfirm: store.fields.confirmNameChange,
    onCancel: store.fields.cancelNameChange,
  },
  h('p', null, t('field_name_dialog_text')),
  h('p', null, t('field_name_dialog_submissions', { count: submissionsOf(usage, field?.id) })),
  ...impactLines(impact, RENAME_TEXTS),
  webhooks > 0 ? h('p', null, t('field_name_dialog_webhooks', { count: webhooks })) : null,
  );
}

// Called as functions, so the observer tracks what each dialog reads from the store.
function BuilderDialogs({ store, builder }) {
  return h(React.Fragment, null,
    StepDeleteDialog({ store, builder }),
    FieldDeleteDialog({ store, builder }),
    RowDeleteDialog({ store, builder }),
    NameDialog({ store, builder }));
}

export default observer(BuilderDialogs);
