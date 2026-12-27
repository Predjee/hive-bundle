import React from 'react';
import { AbstractFormToolbarAction } from 'sulu-admin-bundle/views';
import { sectionId } from '../settings/documentModel';
import { helpToolbarItem } from './helpToolbarItem';
import { outlineOf } from './helpModel';
import HelpPanel from './HelpPanel';

/** The Help button of a form or settings screen; a settings document adds its sections as an outline. */
export default class HelpToolbarAction extends AbstractFormToolbarAction {
  get view() {
    return this.options.view;
  }

  getNode(index) {
    const document = this.form;

    return React.createElement(HelpPanel, {
      key: `help-${index}`,
      view: this.view,
      router: this.router,
      outline: outlineOf(document?.sections, sectionId),
      onJump: (id) => document?.scrollSpy?.jumpTo(id),
    });
  }

  getToolbarItemConfig() {
    return helpToolbarItem(this.options.view);
  }
}
