import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson } from './request';

/** Opens a page of the website in a new tab, with the signed address the server gives for it. */
export default function openSignedPage(endpoint) {
  // Opened before the request, so pop-up blockers treat it as a direct result of the click.
  const tab = window.open('', '_blank');

  return getJson(endpoint)
    .then(({ url }) => {
      if (tab) {
        tab.opener = null;
        tab.location.href = url;
      } else {
        window.open(url, '_blank', 'noopener');
      }
    })
    .catch((error) => {
      tab?.close();
      snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
    });
}
