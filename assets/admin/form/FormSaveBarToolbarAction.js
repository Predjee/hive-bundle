import React from 'react';
import { observer } from 'mobx-react';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import { translate } from 'sulu-admin-bundle/utils';
import SaveBar from '../shared/settings/SaveBar';
import { saveState } from '../shared/settings/documentModel';
import { DRAFT_LABEL, formSaveState, WAITING_STATE } from './formSaveState';

const h = React.createElement;

const FormSaveBar = observer(function FormSaveBar({ store, onSave, onUndo }) {
  const changed = store.dirty ? 1 : 0;
  const { publishes, label, waiting } = formSaveState(store.data, store.dirty);

  return h(SaveBar, {
    state: waiting ? WAITING_STATE : saveState(changed, !store.id),
    changedCount: changed,
    saving: store.saving,
    justSaved: false,
    saveLabel: label && translate(label),
    canSave: waiting,
    secondary: publishes ? { label: translate(DRAFT_LABEL), onClick: () => onSave({ action: 'draft' }) } : null,
    onSave: () => onSave(publishes ? { action: 'publish' } : undefined),
    onUndo,
  });
});

/** The save bar under the steps of a form: online, saving and going live are two things. */
export default class FormSaveBarToolbarAction extends AbstractFormToolbarAction {
  getToolbarItemConfig() {
    return undefined;
  }

  getNode(index) {
    const store = this.resourceFormStore;

    return h(FormSaveBar, {
      key: `form-save-bar-${index}`,
      store,
      onSave: (options) => this.form.submit(options),
      onUndo: () => store.resourceStore?.load?.(),
    });
  }
}
