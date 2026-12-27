import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import laterTab from './laterTab';
import { getJson } from './request';

/** Opens a page of the website in a new tab, with the signed address the server gives for it. */
export default function openSignedPage(endpoint) {
  const tab = laterTab();

  return getJson(endpoint)
    .then(({ url }) => tab.go(url))
    .catch((error) => {
      tab.close();
      snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);
    });
}
