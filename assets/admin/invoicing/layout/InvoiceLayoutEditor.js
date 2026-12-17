import React from 'react';
import { action, computed, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { userStore } from 'sulu-admin-bundle/stores';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Note, visuallyHidden } from '../../shared/ui';
import { serverLabel, t } from './editorText';
import InvoicePage, { blockId } from './InvoicePage';
import LayoutPanel from './LayoutPanel';
import LayoutVersions from './LayoutVersions';
import {
  LOGO_KEEP, PREVIEW_SOURCES, addBlock, blockOf, changeBodyMode, changeSetting, changeStyle, isChanged, moveBlock,
  moveWithinZone, placementAt, removeBlock, violationsByPath,
} from './invoiceLayoutState';
import {
  loadInvoiceLayout, loadInvoiceLayoutVersion, loadInvoiceLayoutVersions, previewInvoiceLayout, previewInvoiceLayoutVersion, saveInvoiceLayout,
} from './invoiceLayoutRequests';
import { ensureInvoiceLayoutStyles } from './invoiceLayoutStyles';

const h = React.createElement;

const VERSIONS_TITLE_ID = 'yh-il-versions-title';
const VIEWING_BACK_ID = 'yh-il-viewing-back';

const formatDate = (value) => new Date(value).toLocaleDateString(userStore.systemLocale || undefined, { dateStyle: 'medium' });

/** Which tab shows a reason the server gave, so the editor lands where it can fix it. */
const tabOfViolation = (path) => (path.startsWith('style.') || path === 'bodyMode' ? 'look' : 'blocks');

class InvoiceLayoutEditor extends React.Component {
  focusAfterUpdate = null;

  constructor(props) {
    super(props);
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
      // Plain values replaced whole on every change, so mobx does not wrap the definition.
      data: observable.ref,
      definition: observable.ref,
      logoMedia: observable.ref,
      selected: observable.ref,
      violations: observable.ref,
      drag: observable.ref,
      announcement: observable.ref,
      versions: observable.ref,
      viewing: observable.ref,
      readOnly: computed,
      shown: computed,
      changed: computed,
    });
  }

  componentDidMount() {
    ensureInvoiceLayoutStyles();
    loadInvoiceLayout().then(action((data) => {
      this.data = data;
      this.definition = data.layout.definition;
    })).catch(action(() => {
      this.failed = true;
    }));
  }

  componentDidUpdate() {
    if (this.focusAfterUpdate !== null) {
      document.getElementById(this.focusAfterUpdate)?.focus();
      this.focusAfterUpdate = null;
    }
  }

  get locale() {
    const locales = this.data?.locales ?? [];

    return locales.includes(userStore.contentLocale) ? userStore.contentLocale : locales[0];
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
    this.announcement = { id: (this.announcement?.id ?? 0) + 1, text };
  }

  /** A placement that changed keeps the selection and the keyboard focus with it. */
  placed = action(({ definition, at }, announcement) => {
    if (at === null) {
      return;
    }
    this.definition = definition;
    this.selected = at;
    this.focusAfterUpdate = blockId(at);
    this.announce(announcement(at));
  });

  handleSelect = action((at) => {
    this.selected = at;
    this.tab = 'selected';
  });

  handleAdd = (key, zone) => this.placed(
    addBlock(this.data, this.definition, key, zone),
    (at) => t('announce_added', { block: this.label(at), zone: this.zoneLabel(at.zone) }),
  );

  handleMove = (from, to) => this.placed(
    moveBlock(this.data, this.definition, from, to),
    (at) => t('announce_moved_to', { block: this.label(at), zone: this.zoneLabel(at.zone) }),
  );

  handleStep = (at, step) => this.placed(
    moveWithinZone(this.data, this.definition, at, step),
    (moved) => t('announce_moved', { block: this.label(moved), position: moved.index + 1 }),
  );

  handleRemove = action((at) => {
    const label = this.label(at);
    const definition = removeBlock(this.data, this.definition, at);
    if (definition === this.definition) {
      return;
    }
    this.definition = definition;
    this.selected = null;
    this.announce(t('announce_removed', { block: label }));
  });

  handleSetting = action((at, name, value) => {
    this.definition = changeSetting(this.definition, at, name, value);
  });

  handleStyle = action((name, value) => {
    this.definition = changeStyle(this.definition, name, value);
  });

  handleBodyMode = action((bodyMode) => {
    this.definition = changeBodyMode(this.definition, bodyMode);
  });

  handleLogo = action((logo, media) => {
    this.logo = logo;
    this.logoMedia = media;
  });

  handleTab = action((tab) => {
    this.tab = tab;
  });

  handleDragStart = action((drag) => {
    this.drag = drag;
  });

  handleDragEnd = action(() => {
    this.drag = null;
  });

  refused = action((error) => {
    const violations = error?.violations ?? [];
    this.violations = violationsByPath(violations);
    if (violations.length > 0) {
      this.tab = tabOfViolation(violations[0].path);
    }
    snackbarStore.add({ type: 'error', text: error?.message || t('save_failed') }, 6000);
  });

  save = action(() => {
    this.saving = true;
    saveInvoiceLayout(this.definition, this.logo)
      .then(action((layout) => {
        this.data = { ...this.data, layout };
        this.definition = layout.definition;
        this.logo = LOGO_KEEP;
        this.logoMedia = null;
        this.violations = {};
        snackbarStore.add({ type: 'success', text: t('saved', { version: layout.version.number }) }, 3000);
      }))
      .catch(this.refused)
      .finally(action(() => {
        this.saving = false;
      }));
  });

  showVersions = action(() => {
    this.showingVersions = true;
    this.viewing = null;
    this.selected = null;
    this.versions = null;
    this.versionsFailed = false;
    this.focusAfterUpdate = VERSIONS_TITLE_ID;
    loadInvoiceLayoutVersions().then(action((versions) => {
      this.versions = versions;
    })).catch(action(() => {
      this.versionsFailed = true;
    }));
  });

  openVersion = (version) => loadInvoiceLayoutVersion(version.id)
    .then(action((layout) => {
      this.viewing = { id: version.id, layout, definition: layout.definition, logo: LOGO_KEEP, violations: {} };
      this.showingVersions = false;
      this.selected = null;
      this.tab = 'look';
      this.focusAfterUpdate = VIEWING_BACK_ID;
    }))
    .catch(() => snackbarStore.add({ type: 'error', text: t('versions_load_failed') }, 6000));

  backToLayout = action(() => {
    this.showingVersions = false;
    this.viewing = null;
    this.selected = null;
  });

  preview = action((source) => {
    // Opened before the request, so pop-up blockers treat it as a direct result of the click.
    const tab = window.open('', '_blank');
    this.previewing = true;
    const request = this.viewing
      ? previewInvoiceLayoutVersion(this.viewing.id, source, this.locale)
      : previewInvoiceLayout(this.definition, this.logo, source, this.locale);
    request
      .then((blob) => {
        const url = URL.createObjectURL(blob);
        if (tab) {
          tab.opener = null;
          tab.location.href = url;
        }
        // Long enough for the tab to load it; the URL holds the whole document in memory until then.
        setTimeout(() => URL.revokeObjectURL(url), 60000);
      })
      .catch((error) => {
        tab?.close();
        this.refused(error);
      })
      .finally(action(() => {
        this.previewing = false;
      }));
  });

  versionLine() {
    const { version } = this.data.layout;
    if (this.viewing) {
      const viewed = this.viewing.layout.version;

      return h('div', { className: 'yh-il__viewing' },
        h(Note, null, t('viewing_version', { number: viewed.number, date: formatDate(viewed.savedAt) })),
        h('div', { className: 'yh-il__viewing-actions' },
          h(Button, { id: VIEWING_BACK_ID, small: true, icon: 'chevronLeft', onClick: this.showVersions }, t('versions_back_to_list')),
          h(Button, { small: true, variant: 'ghost', onClick: this.backToLayout }, t('versions_back'))));
    }

    return h('div', { className: 'yh-il__version' },
      h('p', null, version ? t('version', { number: version.number, date: formatDate(version.savedAt) }) : t('version_none')),
      version ? h(Button, { small: true, variant: 'ghost', icon: 'list', onClick: this.showVersions }, t('versions_show')) : null);
  }

  render() {
    if (this.failed) {
      return h(Note, { tone: 'attention' }, t('load_failed'));
    }
    if (this.data === null) {
      return h(Loader);
    }

    if (this.showingVersions) {
      return h(LayoutVersions, {
        versions: this.versions,
        failed: this.versionsFailed,
        titleId: VERSIONS_TITLE_ID,
        formatDate,
        onOpen: this.openVersion,
        onBack: this.backToLayout,
      });
    }

    const { announcement, shown } = this;
    const data = this.viewing ? { ...this.data, layout: shown.layout } : this.data;

    return h('div', null,
      this.versionLine(),
      !this.data.canEdit && !this.viewing ? h(Note, null, t('read_only')) : null,
      h('div', { className: 'yh-il' },
        h(InvoicePage, {
          catalog: this.data,
          definition: shown.definition,
          selected: this.selected,
          violations: shown.violations,
          readOnly: this.readOnly,
          accentColor: shown.definition.style.accentColor,
          drag: this.drag,
          onSelect: this.handleSelect,
          onMove: this.handleMove,
          onAdd: this.handleAdd,
          onStep: this.handleStep,
          onRemove: this.handleRemove,
          onDragStart: this.handleDragStart,
          onDragEnd: this.handleDragEnd,
        }),
        h(LayoutPanel, {
          tab: this.tab,
          data,
          definition: shown.definition,
          selected: this.selected,
          logo: shown.logo,
          logoMedia: this.viewing ? null : this.logoMedia,
          violations: shown.violations,
          readOnly: this.readOnly,
          onTab: this.handleTab,
          onStyle: this.handleStyle,
          onBodyMode: this.handleBodyMode,
          onLogo: this.handleLogo,
          onAdd: this.handleAdd,
          onSetting: this.handleSetting,
          onDragStart: this.handleDragStart,
          onDragEnd: this.handleDragEnd,
        })),
      h('div', { role: 'status', style: visuallyHidden }, announcement ? h('span', { key: announcement.id }, announcement.text) : null));
  }
}

export default withToolbar(observer(InvoiceLayoutEditor), function () {
  return {
    items: [
      {
        type: 'button',
        label: translate('sulu_admin.save'),
        icon: 'su-save',
        loading: this.saving,
        disabled: this.readOnly || !this.changed || this.saving,
        onClick: this.save,
      },
      {
        type: 'dropdown',
        label: t('preview'),
        icon: 'su-eye',
        loading: this.previewing,
        disabled: this.data === null || this.showingVersions || this.previewing,
        options: PREVIEW_SOURCES.map((source) => ({ label: t(`preview_${source}`), onClick: () => this.preview(source) })),
      },
    ],
  };
});
