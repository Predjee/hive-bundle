import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { t } from './editorText';
import { LOGO_KEEP, previewChoices, violationsByPath } from './invoiceLayoutState';
import { previewInvoiceLayout, previewInvoiceLayoutVersion, saveInvoiceLayout } from './invoiceLayoutRequests';

/** Which tab shows a reason the server gave, so the editor lands where it can fix it. */
const tabOfViolation = (path) => (path.startsWith('style.') || path === 'bodyMode' ? 'look' : 'blocks');

// Long enough for the preview tab to load it; the URL holds the whole document in memory until then.
const PREVIEW_URL_LIFETIME = 60000;

function refused(store, error) {
  const violations = error?.violations ?? [];
  store.set({ violations: violationsByPath(violations), ...(violations.length > 0 ? { tab: tabOfViolation(violations[0].path) } : {}) });
  snackbarStore.add({ type: 'error', text: error?.message || t('save_failed') }, 6000);
}

function save(store) {
  store.set({ saving: true });
  saveInvoiceLayout(store.definition, store.logo)
    .then((layout) => {
      store.set({ data: { ...store.data, layout }, definition: layout.definition, logo: LOGO_KEEP, logoMedia: null, violations: {} });
      snackbarStore.add({ type: 'success', text: t('saved', { version: layout.version.number }) }, 3000);
    })
    .catch((error) => refused(store, error))
    .finally(() => store.set({ saving: false }));
}

function preview(store, source) {
  // Opened before the request, so pop-up blockers treat it as a direct result of the click.
  const tab = window.open('', '_blank');
  store.set({ previewing: true });
  const request = store.viewing
    ? previewInvoiceLayoutVersion(store.viewing.id, source, store.locale)
    : previewInvoiceLayout(store.definition, store.logo, source, store.locale);
  request
    .then((blob) => {
      const url = URL.createObjectURL(blob);
      if (tab) {
        tab.opener = null;
        tab.location.href = url;
      }
      setTimeout(() => URL.revokeObjectURL(url), PREVIEW_URL_LIFETIME);
    })
    .catch((error) => {
      tab?.close();
      refused(store, error);
    })
    .finally(() => store.set({ previewing: false }));
}

/** Save, and a preview with the sample or with the latest invoice once one is issued. */
export function toolbarItems(store) {
  return [
    {
      type: 'button',
      label: translate('sulu_admin.save'),
      icon: 'su-save',
      loading: store.saving,
      disabled: store.readOnly || !store.changed || store.saving,
      onClick: () => save(store),
    },
    {
      type: 'dropdown',
      label: t('preview'),
      icon: 'su-eye',
      loading: store.previewing,
      disabled: store.data === null || store.showingVersions || store.previewing,
      options: previewChoices(store.data?.hasInvoice === true).map((choice) => ({
        label: t(choice.labelKey),
        disabled: choice.disabled,
        onClick: () => preview(store, choice.source),
      })),
    },
  ];
}
