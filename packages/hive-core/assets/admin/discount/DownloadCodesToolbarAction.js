import { translate } from 'sulu-admin-bundle/utils';
import DownloadToolbarAction from '../shared/DownloadToolbarAction';

// For a mail merge.
export default class DownloadCodesToolbarAction extends DownloadToolbarAction {
  endpoint(id) {
    return `/admin/api/hive/discount-code-series/${id}/download`;
  }

  label() {
    return translate('yiggle_hive.commerce.discount_series.download');
  }

  failedText() {
    return translate('yiggle_hive.commerce.discount_series.download_failed');
  }

  fallbackName() {
    return 'codes.xlsx';
  }
}
