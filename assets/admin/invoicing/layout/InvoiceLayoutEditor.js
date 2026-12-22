import React from 'react';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { HelpPanel, helpToolbarItem, helpViewOfRoute } from '../../shared/help';
import { Note, VisuallyHidden } from '../../shared/ui';
import { t } from './editorText';
import InvoicePage from './InvoicePage';
import InvoiceLayoutStore, { VERSIONS_TITLE_ID } from './InvoiceLayoutStore';
import LayoutPanel from './LayoutPanel';
import LayoutVersions from './LayoutVersions';
import { toolbarItems } from './layoutToolbar';
import VersionLine, { formatDate } from './VersionLine';
import styles from './InvoiceLayoutEditor.scss';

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

    return h('div', { className: styles.editor },
      h(InvoicePage, {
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
      h(LayoutPanel, {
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
      }));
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

    const helpView = helpViewOfRoute(this.props.router);

    return h('div', null,
      helpView ? h(HelpPanel, { view: helpView, router: this.props.router }) : null,
      h(VersionLine, { store }),
      !store.data.canEdit && !store.viewing ? h(Note, null, t('read_only')) : null,
      this.renderEditor(),
      h(VisuallyHidden, { as: 'div', role: 'status' }, announcement ? h('span', { key: announcement.id }, announcement.text) : null));
  }
}

export default withToolbar(observer(InvoiceLayoutEditor), function () {
  const helpView = helpViewOfRoute(this.props.router);

  return { items: [...toolbarItems(this.store), ...(helpView ? [helpToolbarItem(helpView)] : [])] };
});
