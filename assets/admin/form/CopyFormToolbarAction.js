import React from 'react';
import { action, extendObservable } from 'mobx';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../shared/request';
import { Dialog, FieldLabel, Hint, TextInput } from '../shared/ui';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.copy.${key}`, parameters);

// A form of another kind, such as a checkout, has steps of its own and starts anew.
const PLAIN_KIND = 'form';

/** Duplicate: a draft with the same questions and settings. */
export default class CopyFormToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);
    extendObservable(this, { open: false, title: '', busy: false });
    this.set = action((values) => Object.assign(this, values));
  }

  ask = () => {
    // The copy is made of the saved form, so unsaved changes would not be in it.
    if (this.resourceFormStore.dirty) {
      snackbarStore.add({ type: 'warning', text: t('save_first') }, 6000);
      return;
    }
    this.set({ open: true, title: t('proposal', { title: this.resourceFormStore.data.title ?? '' }) });
  };

  confirm = () => {
    this.set({ busy: true });
    sendForJson('POST', `/admin/api/hive/forms/${encodeURIComponent(this.resourceFormStore.id)}/copy`, { title: this.title.trim() })
      .then((copy) => {
        this.set({ open: false, busy: false });
        this.router.navigate(this.router.route.name, { ...this.router.attributes, id: copy.id });
        snackbarStore.add({ type: 'success', text: t('done') }, 5000);
      })
      .catch((error) => {
        this.set({ busy: false });
        snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
      });
  };

  getNode() {
    return h(Dialog, {
      key: 'yiggle_hive.form_copy',
      open: this.open,
      title: t('title'),
      cancelText: translate('sulu_admin.cancel'),
      confirmText: t('confirm'),
      confirmDisabled: this.title.trim() === '',
      confirmLoading: this.busy,
      describedByContent: false,
      onCancel: () => this.set({ open: false }),
      onConfirm: this.confirm,
    },
    h(FieldLabel, { htmlFor: 'hive-copy-form-title' }, t('name')),
    h(TextInput, { id: 'hive-copy-form-title', value: this.title, onChange: (event) => this.set({ title: event.target.value }) }),
    h(Hint, { as: 'p' }, t('help')));
  }

  getToolbarItemConfig() {
    return { type: 'button', label: t('button'), icon: 'su-copy', disabled: !this.resourceFormStore?.id || this.resourceFormStore.data.kind !== PLAIN_KIND, onClick: this.ask };
  }
}
