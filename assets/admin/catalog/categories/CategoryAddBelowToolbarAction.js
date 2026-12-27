import { translate } from 'sulu-admin-bundle/utils';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';

/** *Add below* on a category: a new category under this one. Its option `addView` names the add view. */
export default class CategoryAddBelowToolbarAction extends AbstractFormToolbarAction {
  getToolbarItemConfig() {
    const id = this.resourceFormStore?.id;

    return {
      type: 'button',
      label: translate('yiggle_hive.catalog.category.add_below'),
      icon: 'su-plus-circle',
      disabled: !id,
      onClick: () => this.router.navigate(this.options.addView, { locale: this.resourceFormStore.locale?.get(), parentId: id }),
    };
  }
}
