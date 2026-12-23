import { translate } from 'sulu-admin-bundle/utils';
import { AbstractListToolbarAction } from 'sulu-admin-bundle/views';

export default class ImportToolbarAction extends AbstractListToolbarAction {
  getToolbarItemConfig() {
    return {
      type: 'button',
      label: translate('yiggle_hive.catalog.transfer.import'),
      icon: 'su-upload',
      onClick: () => this.router.navigate(this.list.props.route.options.importView, { locale: this.list.locale.get() }),
    };
  }
}
