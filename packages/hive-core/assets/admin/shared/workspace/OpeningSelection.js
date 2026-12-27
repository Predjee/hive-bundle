import React from 'react';
import { action, extendObservable } from 'mobx';
import { moveSelection } from './workspaceState';

/**
 * For a list whose rows open their record: arrow keys, Home and End move a highlight, Enter and a click open the row
 * through `open(id)`. It offers what `WorkspaceRows` asks of a selection, without a pane or a URL attribute.
 */
export default class OpeningSelection {
  listRef = React.createRef();

  constructor(idPrefix, open) {
    this.idPrefix = idPrefix;
    this.open = open;
    extendObservable(this, { highlighted: null });
    this.set = action((values) => Object.assign(this, values));
  }

  get activeId() {
    return this.highlighted;
  }

  get paneId() {
    return undefined;
  }

  optionId(id) {
    return `${this.idPrefix}-option-${id}`;
  }

  choose(id) {
    if (id !== null) {
      this.open(id);
    }
  }

  highlight(id) {
    this.set({ highlighted: id });
    document.getElementById(this.optionId(id))?.scrollIntoView({ block: 'nearest' });
  }

  handleListKeyDown(event, ids) {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      const next = moveSelection(ids, this.highlighted, event.key === 'ArrowDown' ? 1 : -1);
      if (next !== null) {
        this.highlight(next);
      }
    } else if (event.key === 'Home' || event.key === 'End') {
      event.preventDefault();
      const next = event.key === 'Home' ? ids[0] : ids[ids.length - 1];
      if (next !== undefined) {
        this.highlight(next);
      }
    } else if (event.key === 'Enter' && this.highlighted) {
      event.preventDefault();
      this.open(this.highlighted);
    }
  }
}
