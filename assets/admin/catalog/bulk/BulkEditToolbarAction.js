import { translate } from 'sulu-admin-bundle/utils';
import { AbstractListToolbarAction } from 'sulu-admin-bundle/views';
import { encodeScope, scopeFromList } from './bulkScope';

/** Opens *Change products* for the ticked products, or for every product the list's search and filters find. */
export default class BulkEditToolbarAction extends AbstractListToolbarAction {
  getToolbarItemConfig() {
    return {
      type: 'button',
      label: translate('yiggle_hive.catalog.bulk.button'),
      icon: 'su-pen',
      onClick: () => {
        const scope = scopeFromList(this.listStore.selectionIds, this.listStore.filterQueryOption, this.listStore.searchTerm.get());
        this.router.navigate(this.list.props.route.options.bulkEditView, {
          locale: this.list.locale.get(),
          scope: encodeScope(scope),
        });
      },
    };
  }
}
