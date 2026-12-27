import { action, extendObservable } from 'mobx';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import { parseFilenameFromContentDisposition, triggerBrowserDownload } from './download';

/** A file about the saved record: a subclass has `endpoint(id)`, `label()`, `failedText()` and `fallbackName()`. */
export default class DownloadToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);

    extendObservable(this, { loading: false });
    this.setLoading = action((loading) => {
      this.loading = loading;
    });
    this.handleClick = () => this.download();
  }

  download() {
    const id = this.resourceFormStore?.id;
    if (!id) {
      return;
    }

    this.setLoading(true);
    fetch(this.endpoint(encodeURIComponent(id)), {
      method: 'GET',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        const filename = parseFilenameFromContentDisposition(response.headers.get('Content-Disposition'), this.fallbackName());

        return response.blob().then((blob) => triggerBrowserDownload(blob, filename));
      })
      .catch(() => {
        snackbarStore.add({ type: 'error', text: this.failedText() }, 6000);
      })
      .finally(() => this.setLoading(false));
  }

  getToolbarItemConfig() {
    return {
      type: 'button',
      label: this.label(),
      icon: 'su-download',
      loading: this.loading,
      disabled: !this.resourceFormStore?.id || this.resourceFormStore.dirty,
      onClick: this.handleClick,
    };
  }
}
