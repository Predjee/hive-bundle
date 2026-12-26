import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson } from '../../shared/request';
import { Dialog } from '../../shared/ui';
import FormVersions from './FormVersions';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.versions.${key}`, parameters);

/** Earlier questions of a form. Putting some back only fills the builder; saving decides what happens with them. */
export default class FormVersionsToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);
    extendObservable(this, { versions: null, busy: false }, { versions: observable.ref });
    this.set = action((values) => Object.assign(this, values));
  }

  get url() {
    return `/admin/api/hive/forms/${encodeURIComponent(this.resourceFormStore.id)}/versions`;
  }

  fail = (error) => {
    this.set({ busy: false });
    snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
  };

  show = () => {
    if (this.resourceFormStore.dirty) {
      snackbarStore.add({ type: 'warning', text: t('save_first') }, 6000);
      return;
    }
    this.set({ busy: true });
    getJson(this.url).then(({ versions }) => this.set({ versions, busy: false })).catch(this.fail);
  };

  restore = ({ number }) => {
    this.set({ busy: true });
    getJson(`${this.url}/${number}`).then(({ steps }) => {
      this.resourceFormStore.change('/steps', steps);
      this.close();
      snackbarStore.add({ type: 'success', text: t('restored', { number }) }, 5000);
    }).catch(this.fail);
  };

  close = () => this.set({ versions: null, busy: false });

  getNode() {
    return h(Dialog, {
      key: 'yiggle_hive.form_versions',
      open: this.versions !== null,
      title: t('title'),
      size: 'large',
      cancelText: t('close'),
      describedByContent: false,
      onCancel: this.close,
    }, this.versions === null ? null : h(FormVersions, {
      versions: this.versions, changesWaiting: this.resourceFormStore.data.changesWaiting === true, busy: this.busy, onRestore: this.restore,
    }));
  }

  getToolbarItemConfig() {
    return { type: 'button', label: t('button'), icon: 'su-clock', loading: this.busy && this.versions === null, disabled: !this.resourceFormStore?.id, onClick: this.show };
  }
}
