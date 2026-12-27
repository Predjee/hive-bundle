import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { triggerBrowserDownload } from '../../shared/download';
import { downloadExport } from './inboxRequests';

const notify = (type, text) => snackbarStore.add({ type, text }, 6000);

/** Downloads the export and tells the editor how it went; resolves whether the file came. */
export function exportList(formId, format, query) {
  notify('info', translate('yiggle_hive.submission.export.preparing'));

  return downloadExport(formId, format, query)
    .then(({ blob, filename }) => {
      triggerBrowserDownload(blob, filename);
      notify('success', translate('yiggle_hive.submission.export.success'));

      return true;
    })
    .catch((error) => {
      notify('error', error.message ? `${translate('yiggle_hive.submission.export.error')} (${error.message})` : translate('yiggle_hive.submission.export.error'));

      return false;
    });
}
