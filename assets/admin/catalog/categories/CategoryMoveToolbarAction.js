import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import MoveDialog from './MoveDialog';
import { TOP } from './categoryOutline';
import { loadOutline, moveCategory } from './categoryRequests';

const h = React.createElement;

const OpenMoveDialog = observer(({ toolbarAction }) => h(MoveDialog, {
  open: toolbarAction.open,
  rows: toolbarAction.rows,
  row: toolbarAction.rows.find((row) => row.id === toolbarAction.id) ?? null,
  onCancel: toolbarAction.close,
  onMove: toolbarAction.move,
}));

/** *Move* on a category: where it goes, with everything below it, to the top or under another category. */
export default class CategoryMoveToolbarAction extends AbstractFormToolbarAction {
  constructor(...args) {
    super(...args);
    extendObservable(this, { open: false, rows: [] }, { rows: observable.ref });
    this.set = action((values) => Object.assign(this, values));
  }

  get id() {
    return this.resourceFormStore?.id;
  }

  get locale() {
    return this.resourceFormStore?.locale?.get();
  }

  close = () => this.set({ open: false });

  move = (destination) => moveCategory(this.id, destination ?? TOP, this.locale).then(() => {
    this.set({ open: false });
    this.resourceFormStore.resourceStore?.load?.();
  });

  getNode(index) {
    return h(OpenMoveDialog, { key: `hive-category-move-${index}`, toolbarAction: this });
  }

  getToolbarItemConfig() {
    return {
      type: 'button',
      label: translate('yiggle_hive.catalog.category.move'),
      icon: 'su-arrows-alt',
      disabled: !this.id || this.resourceFormStore.dirty,
      onClick: () => loadOutline(this.locale).then((rows) => this.set({ rows, open: true })),
    };
  }
}
