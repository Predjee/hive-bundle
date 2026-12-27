import React from 'react';
import { AbstractListToolbarAction } from 'sulu-admin-bundle/views';
import { helpToolbarItem } from './helpToolbarItem';
import HelpPanel from './HelpPanel';

/** The Help button of a list; a list has no sections, so its panel starts at what it is connected to. */
export default class HelpListToolbarAction extends AbstractListToolbarAction {
  getNode() {
    return React.createElement(HelpPanel, { key: 'help', view: this.options.view, router: this.router });
  }

  getToolbarItemConfig() {
    return helpToolbarItem(this.options.view);
  }
}
