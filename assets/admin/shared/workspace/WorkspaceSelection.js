import React from 'react';
import { action, extendObservable } from 'mobx';
import { debounce, moveSelection, selectionFromAttribute } from './workspaceState';

const NARROW_QUERY = '(max-width: 899px)';
const CALM_QUERY = '(prefers-reduced-motion: reduce)';

/**
 * The chosen row of a workspace, kept in the route attribute `attribute` so Back, a reload and a shared link open the
 * same record. Arrow keys highlight a row at once; the URL and the detail follow after a debounce, so moving through
 * rows does not fill the Back button. A narrow screen shows the list or the detail, not both.
 */
export default class WorkspaceSelection {
  listRef = React.createRef();

  paneRef = React.createRef();

  constructor(router, attribute, idPrefix) {
    this.router = router;
    this.attribute = attribute;
    this.idPrefix = idPrefix;
    extendObservable(this, { highlighted: null, narrow: false });

    this.set = action((values) => Object.assign(this, values));
    this.commit = debounce((id) => this.select(id));
  }

  mount() {
    this.media = typeof window.matchMedia === 'function' ? window.matchMedia(NARROW_QUERY) : null;
    this.media?.addEventListener('change', this.handleMedia);
    this.set({ narrow: Boolean(this.media?.matches) });
  }

  dispose() {
    this.media?.removeEventListener('change', this.handleMedia);
    this.commit.cancel();
  }

  handleMedia = (event) => this.set({ narrow: event.matches });

  get selectedId() {
    return selectionFromAttribute(this.router.attributes[this.attribute]);
  }

  get activeId() {
    return this.highlighted ?? this.selectedId;
  }

  get paneId() {
    return `${this.idPrefix}-pane`;
  }

  optionId(id) {
    return `${this.idPrefix}-option-${id}`;
  }

  select(id) {
    this.commit.cancel();
    this.set({ highlighted: null });
    const { [this.attribute]: selected, ...attributes } = this.router.attributes;
    this.router.redirect(this.router.route.name, id === null ? attributes : { ...attributes, [this.attribute]: id });
  }

  /** A click on a row; a pane that is under the list instead of beside it comes into view. */
  choose(id) {
    this.select(id);
    window.requestAnimationFrame(() => {
      const [list, pane] = [this.listRef.current, this.paneRef.current];
      if (list && pane && pane.getBoundingClientRect().top >= list.getBoundingClientRect().bottom) {
        pane.scrollIntoView({ block: 'start', behavior: window.matchMedia?.(CALM_QUERY).matches ? 'auto' : 'smooth' });
      }
    });
  }

  showsPane(hasRows) {
    return this.narrow ? this.selectedId !== null : this.selectedId !== null || hasRows;
  }

  get showsList() {
    return !this.narrow || this.selectedId === null;
  }

  handleListKeyDown(event, ids) {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      const next = moveSelection(ids, this.activeId, event.key === 'ArrowDown' ? 1 : -1);
      if (next !== null) {
        this.set({ highlighted: next });
        document.getElementById(this.optionId(next))?.scrollIntoView({ block: 'nearest' });
        this.commit(next);
      }
    } else if (event.key === 'Home' || event.key === 'End') {
      event.preventDefault();
      const next = event.key === 'Home' ? ids[0] : ids[ids.length - 1];
      if (next !== undefined) {
        this.select(next);
      }
    } else if ((event.key === 'Enter' || (event.key === 'Tab' && !event.shiftKey)) && this.activeId) {
      event.preventDefault();
      if (this.activeId !== this.selectedId) {
        this.select(this.activeId);
      }
      // The pane mounts after the URL changed, so focus waits a frame.
      window.requestAnimationFrame(() => this.paneRef.current?.focus());
    }
  }

  handlePaneKeyDown = (event) => {
    if (event.key === 'Escape' && !event.defaultPrevented) {
      event.preventDefault();
      if (this.narrow) {
        this.select(null);
      }
      window.requestAnimationFrame(() => this.listRef.current?.focus());
    }
  };
}
