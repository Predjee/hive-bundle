import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import openSignedPage from '../shared/openSignedPage';

const t = (key) => translate(`yiggle_hive.form.preview.${key}`);

export default class FormPreviewToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);
    this.handleClick = this.handleClick.bind(this);
  }

  notify(type, text) {
    snackbarStore.add({ type, text }, 6000);
  }

  handleClick() {
    const id = this.resourceFormStore?.id;
    if (!id) {
      return;
    }

    // The preview renders the saved form, so unsaved changes would not show up.
    if (this.resourceFormStore.dirty) {
      this.notify('warning', t('save_first'));
      return;
    }

    openSignedPage(`/admin/api/hive/forms/${encodeURIComponent(id)}/preview-link`);
  }

  getToolbarItemConfig() {
    return {
      type: 'button',
      label: t('button'),
      icon: 'su-eye',
      disabled: !this.resourceFormStore?.id,
      onClick: this.handleClick,
    };
  }
}
