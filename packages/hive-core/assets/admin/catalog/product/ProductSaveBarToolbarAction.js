import React from 'react';
import { observer } from 'mobx-react';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import SaveBar from '../../shared/settings/SaveBar';
import { saveState } from '../../shared/settings/documentModel';
import { discardDraft } from './productRequests';
import { productSaveState } from './productSaveState';

const h = React.createElement;

const ProductSaveBar = observer(function ProductSaveBar({ store, onAction, onUndo }) {
  const changed = store.dirty ? 1 : 0;
  const { primary, secondary, state, canSave } = productSaveState({ ...store.data, id: store.id }, store.dirty);

  return h(SaveBar, {
    state: state ? { key: state, parameters: {} } : saveState(changed, !store.id),
    changedCount: changed,
    saving: store.saving,
    justSaved: false,
    saveLabel: primary.label && translate(primary.label),
    canSave,
    secondary: secondary && { label: translate(secondary.label), always: secondary.action === 'discard', onClick: () => onAction(secondary.action) },
    onSave: () => onAction(primary.action),
    onUndo,
  });
});

/** The save bar under a product: saving and going live are two things. */
export default class ProductSaveBarToolbarAction extends AbstractFormToolbarAction {
  getToolbarItemConfig() {
    return undefined;
  }

  run = (action) => {
    if (action !== 'discard') {
      return this.form.submit(action ? { action } : undefined);
    }
    const store = this.resourceFormStore;

    return discardDraft(store.id, store.locale.get())
      .then(() => store.resourceStore.reload())
      .catch((error) => snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000));
  };

  getNode(index) {
    const store = this.resourceFormStore;

    return h(ProductSaveBar, { key: `product-save-bar-${index}`, store, onAction: this.run, onUndo: () => store.resourceStore?.load?.() });
  }
}
