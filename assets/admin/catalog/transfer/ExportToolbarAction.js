import { translate } from 'sulu-admin-bundle/utils';
import { AbstractListToolbarAction } from 'sulu-admin-bundle/views';
import { countQuery, scopeFromList } from '../bulk/bulkScope';
import { exportUrl } from './transferModel';

/** Downloads every product the list shows with its search and filters, in every language of the site. */
export default class ExportToolbarAction extends AbstractListToolbarAction {
  getToolbarItemConfig() {
    return {
      type: 'button',
      label: translate('yiggle_hive.catalog.transfer.export'),
      icon: 'su-download',
      onClick: () => {
        const scope = scopeFromList([], this.listStore.filterQueryOption, this.listStore.searchTerm.get());
        window.location.assign(exportUrl(countQuery(scope, this.list.locale.get())));
      },
    };
  }
}
