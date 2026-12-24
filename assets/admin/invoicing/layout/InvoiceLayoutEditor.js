import React from 'react';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { withHelp } from '../../shared/help';
import SaveBar from '../../shared/settings/SaveBar';
import { saveState } from '../../shared/settings/documentModel';
import { BuilderFrame, Note, VisuallyHidden } from '../../shared/ui';
import { t } from './editorText';
import InvoicePage from './InvoicePage';
import InvoiceLayoutStore, { VERSIONS_TITLE_ID } from './InvoiceLayoutStore';
import LayoutPanel from './LayoutPanel';
import LayoutVersions from './LayoutVersions';
import { save, toolbarItems } from './layoutToolbar';
import VersionLine, { formatDate } from './VersionLine';

const h = React.createElement;

/** The invoice page beside its panel; a saved version opens read-only in the same view. */
class InvoiceLayoutEditor extends React.Component {
  store = new InvoiceLayoutStore();

  componentDidMount() {
    this.store.load();
  }

  componentDidUpdate() {
    if (this.store.focusAfterUpdate !== null) {
      document.getElementById(this.store.focusAfterUpdate)?.focus();
      this.store.focusAfterUpdate = null;
    }
  }

  renderEditor() {
    const { store } = this;
    const { shown } = store;
    const data = store.viewing ? { ...store.data, layout: shown.layout } : store.data;
    const drag = { drag: store.drag, onDragStart: store.startDrag, onDragEnd: store.endDrag };

    return h(BuilderFrame, {
      canvas: h(InvoicePage, {
        ...drag,
        catalog: store.data,
        definition: shown.definition,
        selected: store.selected,
        violations: shown.violations,
        readOnly: store.readOnly,
        warnings: store.changed ? [] : shown.layout.warnings,
        accentColor: (store.viewing ? shown.layout.brand : store.data.houseStyle)?.accent ?? null,
        onSelect: store.select,
        onMove: store.move,
        onAdd: store.add,
        onStep: store.step,
        onRemove: store.remove,
      }),
      panel: h(LayoutPanel, {
        tab: store.tab,
        data,
        definition: shown.definition,
        selected: store.selected,
        viewing: store.viewing !== null,
        router: this.props.router,
        violations: shown.violations,
        readOnly: store.readOnly,
        onTab: store.showTab,
        onStyle: store.changeStyle,
        onBodyMode: store.changeBodyMode,
        onAdd: store.add,
        onSetting: store.changeSetting,
        onDragStart: store.startDrag,
        onDragEnd: store.endDrag,
      }),
      footer: store.readOnly || store.viewing ? null : h(SaveBar, {
        state: saveState(store.changed ? 1 : 0),
        changedCount: store.changed ? 1 : 0,
        saving: store.saving,
        justSaved: false,
        onSave: () => save(store),
        onUndo: store.undo,
      }),
    });
  }

  render() {
    const { store } = this;
    if (store.failed) {
      return h(Note, { tone: 'attention' }, t('load_failed'));
    }
    if (store.data === null) {
      return h(Loader);
    }
    if (store.showingVersions) {
      return h(LayoutVersions, {
        versions: store.versions,
        failed: store.versionsFailed,
        titleId: VERSIONS_TITLE_ID,
        formatDate,
        onOpen: store.openVersion,
        onBack: store.backToLayout,
      });
    }

    const { announcement } = store;

    return h('div', null,
      h(VersionLine, { store }),
      !store.data.canEdit && !store.viewing ? h(Note, null, t('read_only')) : null,
      this.renderEditor(),
      h(VisuallyHidden, { as: 'div', role: 'status' }, announcement ? h('span', { key: announcement.id }, announcement.text) : null));
  }
}

export default withHelp(observer(InvoiceLayoutEditor), function () {
  return { items: toolbarItems(this.store) };
});
