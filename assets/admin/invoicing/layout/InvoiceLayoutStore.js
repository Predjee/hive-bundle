import { action, computed, extendObservable, observable } from 'mobx';
import { userStore } from 'sulu-admin-bundle/stores';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { serverLabel, t } from './editorText';
import { blockId } from './InvoicePage';
import {
  LOGO_KEEP, addBlock, blockOf, changeBodyMode, changeSetting, changeStyle, isChanged, moveBlock, moveWithinZone,
  placementAt, removeBlock,
} from './invoiceLayoutState';
import { loadInvoiceLayout, loadInvoiceLayoutVersion, loadInvoiceLayoutVersions } from './invoiceLayoutRequests';

export const VERSIONS_TITLE_ID = 'yh-il-versions-title';
export const VIEWING_BACK_ID = 'yh-il-viewing-back';

// Plain values replaced whole on every change, so mobx does not wrap the definition.
const REFERENCES = ['data', 'definition', 'logoMedia', 'selected', 'violations', 'drag', 'announcement', 'versions', 'viewing'];

/**
 * The layout being edited, or a saved version being viewed, and what the editor has selected. A placement that changed
 * keeps the selection and the keyboard focus with it.
 */
export default class InvoiceLayoutStore {
  focusAfterUpdate = null;

  constructor() {
    extendObservable(this, {
      data: null,
      failed: false,
      definition: null,
      logo: LOGO_KEEP,
      logoMedia: null,
      selected: null,
      tab: 'look',
      violations: {},
      saving: false,
      previewing: false,
      drag: null,
      announcement: null,
      showingVersions: false,
      versions: null,
      versionsFailed: false,
      viewing: null,
      get readOnly() {
        return !this.data?.canEdit || this.viewing !== null;
      },
      get shown() {
        return this.viewing ?? { layout: this.data.layout, definition: this.definition, logo: this.logo, violations: this.violations };
      },
      get changed() {
        return this.data !== null && isChanged(this.data.layout.definition, this.definition, this.logo);
      },
    }, {
      ...Object.fromEntries(REFERENCES.map((name) => [name, observable.ref])),
      readOnly: computed,
      shown: computed,
      changed: computed,
    });
  }

  get locale() {
    const locales = this.data?.locales ?? [];

    return locales.includes(userStore.contentLocale) ? userStore.contentLocale : locales[0];
  }

  set = action((changes) => {
    Object.assign(this, changes);
  });

  load() {
    loadInvoiceLayout()
      .then((data) => this.set({ data, definition: data.layout.definition }))
      .catch(() => this.set({ failed: true }));
  }

  label(at) {
    const placement = placementAt(this.definition, at);
    const block = placement ? blockOf(this.data, placement.block) : null;

    return block ? serverLabel(block.label) : t('unavailable_block');
  }

  zoneLabel(zone) {
    return serverLabel(this.data.zones.find((candidate) => candidate.key === zone)?.label);
  }

  announce(text) {
    this.set({ announcement: { id: (this.announcement?.id ?? 0) + 1, text } });
  }

  placed({ definition, at }, announcement) {
    if (at === null) {
      return;
    }
    this.focusAfterUpdate = blockId(at);
    this.set({ definition, selected: at });
    this.announce(announcement(at));
  }

  select = (at) => this.set({ selected: at, tab: 'selected' });

  add = (key, zone) => this.placed(
    addBlock(this.data, this.definition, key, zone),
    (at) => t('announce_added', { block: this.label(at), zone: this.zoneLabel(at.zone) }),
  );

  move = (from, to) => this.placed(
    moveBlock(this.data, this.definition, from, to),
    (at) => t('announce_moved_to', { block: this.label(at), zone: this.zoneLabel(at.zone) }),
  );

  step = (at, step) => this.placed(
    moveWithinZone(this.data, this.definition, at, step),
    (moved) => t('announce_moved', { block: this.label(moved), position: moved.index + 1 }),
  );

  remove = (at) => {
    const label = this.label(at);
    const definition = removeBlock(this.data, this.definition, at);
    if (definition === this.definition) {
      return;
    }
    this.set({ definition, selected: null });
    this.announce(t('announce_removed', { block: label }));
  };

  changeSetting = (at, name, value) => this.set({ definition: changeSetting(this.definition, at, name, value) });

  changeStyle = (name, value) => this.set({ definition: changeStyle(this.definition, name, value) });

  changeBodyMode = (bodyMode) => this.set({ definition: changeBodyMode(this.definition, bodyMode) });

  changeLogo = (logo, media) => this.set({ logo, logoMedia: media });

  showTab = (tab) => this.set({ tab });

  startDrag = (drag) => this.set({ drag });

  endDrag = () => this.set({ drag: null });

  showVersions = () => {
    this.focusAfterUpdate = VERSIONS_TITLE_ID;
    this.set({ showingVersions: true, viewing: null, selected: null, versions: null, versionsFailed: false });
    loadInvoiceLayoutVersions()
      .then((versions) => this.set({ versions }))
      .catch(() => this.set({ versionsFailed: true }));
  };

  openVersion = (version) => loadInvoiceLayoutVersion(version.id)
    .then((layout) => {
      this.focusAfterUpdate = VIEWING_BACK_ID;
      this.set({
        viewing: { id: version.id, layout, definition: layout.definition, logo: LOGO_KEEP, violations: {} },
        showingVersions: false,
        selected: null,
        tab: 'look',
      });
    })
    .catch(() => snackbarStore.add({ type: 'error', text: t('versions_load_failed') }, 6000));

  backToLayout = () => this.set({ showingVersions: false, viewing: null, selected: null });
}
