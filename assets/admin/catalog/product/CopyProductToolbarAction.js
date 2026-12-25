import React from 'react';
import { action, extendObservable } from 'mobx';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { Dialog, FieldLabel, Hint, SwitchRow, TextInput } from '../../shared/ui';
import { copyProduct } from './productRequests';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.catalog.copy.${key}`);

/** Duplicate: a new product with this one's values and categories, under a new article number. */
export default class CopyProductToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);
    extendObservable(this, { open: false, sku: '', withVariants: true, busy: false });
    this.set = action((values) => Object.assign(this, values));
  }

  confirm = () => {
    this.set({ busy: true });
    copyProduct(this.resourceFormStore.id, this.resourceFormStore.locale.get(), this.sku, this.withVariants)
      .then((copy) => {
        this.set({ open: false, busy: false, sku: '' });
        this.router.navigate(this.router.route.name, { ...this.router.attributes, id: copy.id });
      })
      .catch((error) => {
        this.set({ busy: false });
        snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
      });
  };

  getNode() {
    return h(Dialog, {
      key: 'yiggle_hive.catalog_copy',
      open: this.open,
      title: t('title'),
      cancelText: translate('sulu_admin.cancel'),
      confirmText: t('confirm'),
      confirmDisabled: this.sku.trim() === '',
      confirmLoading: this.busy,
      describedByContent: false,
      onCancel: () => this.set({ open: false }),
      onConfirm: this.confirm,
    },
    h(FieldLabel, { htmlFor: 'hive-copy-sku' }, t('sku')),
    h(TextInput, { id: 'hive-copy-sku', value: this.sku, onChange: (event) => this.set({ sku: event.target.value }) }),
    h(Hint, { as: 'p' }, t('sku_help')),
    this.resourceFormStore.data.hasVariants && h(SwitchRow, { id: 'hive-copy-variants', label: t('with_variants'), checked: this.withVariants, onChange: (checked) => this.set({ withVariants: checked }) }));
  }

  getToolbarItemConfig() {
    return { type: 'button', label: t('button'), icon: 'su-copy', disabled: !this.resourceFormStore.id, onClick: () => this.set({ open: true }) };
  }
}
