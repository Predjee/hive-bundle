import React from 'react';
import { observer } from 'mobx-react';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import SaveBar from './SaveBar';
import { saveState } from './documentModel';

const h = React.createElement;

/** The save bar under a form Sulu renders, so it saves like every Hive document; Sulu's store stays the source. */
const FormSaveBar = observer(function FormSaveBar({ store, onSave, onUndo }) {
  const changed = store.dirty ? 1 : 0;

  return h(SaveBar, { state: saveState(changed, !store.id), changedCount: changed, saving: store.saving, justSaved: false, onSave, onUndo });
});

/** In place of Sulu's toolbar Save on a Hive screen whose form Sulu renders: no button, the bar under the form. */
export default class SaveBarToolbarAction extends AbstractFormToolbarAction {
  getToolbarItemConfig() {
    return undefined;
  }

  getNode(index) {
    const store = this.resourceFormStore;

    return h(FormSaveBar, {
      key: `save-bar-${index}`,
      store,
      onSave: () => this.form.submit(),
      onUndo: () => store.resourceStore?.load?.(),
    });
  }
}
