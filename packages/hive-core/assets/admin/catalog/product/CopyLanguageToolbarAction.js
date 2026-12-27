import React from 'react';
import { action, extendObservable } from 'mobx';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { Dialog, FieldLabel, Hint, Select, SwitchRow } from '../../shared/ui';
import { copyLanguage } from './productRequests';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.copy_language.${key}`, parameters);

/** Fills the open language with the texts of another, only where empty unless asked. */
export default class CopyLanguageToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);
    extendObservable(this, { open: false, from: '', overwrite: false, busy: false });
    this.set = action((values) => Object.assign(this, values));
  }

  others = () => (this.router.route.options.locales ?? []).filter((locale) => locale !== this.resourceFormStore.locale.get());

  confirm = () => {
    this.set({ busy: true });
    copyLanguage(this.resourceFormStore.id, this.resourceFormStore.locale.get(), this.from, this.overwrite)
      .then(() => {
        this.set({ open: false, busy: false });
        this.resourceFormStore.resourceStore.reload();
        snackbarStore.add({ type: 'success', text: t('done') }, 4000);
      })
      .catch((error) => {
        this.set({ busy: false });
        snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
      });
  };

  getNode() {
    return h(Dialog, {
      key: 'yiggle_hive.catalog_copy_language',
      open: this.open,
      title: t('title', { locale: this.resourceFormStore.locale.get()?.toUpperCase() }),
      cancelText: translate('sulu_admin.cancel'),
      confirmText: t('confirm'),
      confirmDisabled: this.from === '',
      confirmLoading: this.busy,
      describedByContent: false,
      onCancel: () => this.set({ open: false }),
      onConfirm: this.confirm,
    },
    h(FieldLabel, { htmlFor: 'hive-copy-from' }, t('from')),
    h(Select, { id: 'hive-copy-from', value: this.from, items: this.others().map((locale) => ({ value: locale, label: locale.toUpperCase() })), onChange: (from) => this.set({ from }) }),
    h(SwitchRow, { id: 'hive-copy-overwrite', label: t('overwrite'), checked: this.overwrite, onChange: (overwrite) => this.set({ overwrite }) }),
    h(Hint, { as: 'p' }, t('help')));
  }

  getToolbarItemConfig() {
    return { type: 'button', label: t('button'), icon: 'su-globe', disabled: !this.resourceFormStore.id || this.others().length === 0, onClick: () => this.set({ open: true }) };
  }
}
