import { translate } from 'sulu-admin-bundle/utils';
import DownloadToolbarAction from '../shared/DownloadToolbarAction';

const LABELS = {
  mailing: 'yiggle_hive.crm.group.download.mailing',
  everybody: 'yiggle_hive.crm.group.download.everybody',
};

/** `for`: a mailing holds only who may be mailed, each with the link that stops it. */
export default class DownloadContactGroupToolbarAction extends DownloadToolbarAction {
  purpose() {
    return this.options.for === 'mailing' ? 'mailing' : 'everybody';
  }

  endpoint(id) {
    return `/admin/api/hive/contact-groups/${id}/download?for=${this.purpose()}`;
  }

  label() {
    return translate(LABELS[this.purpose()]);
  }

  failedText() {
    return translate('yiggle_hive.crm.group.download.failed');
  }

  fallbackName() {
    return 'contacts.xlsx';
  }
}
