import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { requestOpen } from '../../shared/sectionRequest';
import { ConsequenceDialog, classNames } from '../../shared/ui';
import ExportDialog from '../ExportDialog';
import InboxList from './InboxList';
import InboxPane from './InboxPane';
import InboxRow from './InboxRow';
import InboxStore from './InboxStore';
import { exportList } from './inboxExport';
import { removeSubmission } from './inboxRequests';
import { debounce, moveSelection, replaceRow, rowTitle, selectionFromAttribute } from './inboxState';
import styles from './InboxView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);

const NARROW_QUERY = '(max-width: 899px)';
const SETTINGS_VIEW = 'yiggle_hive.form_edit.details';

/** The selection lives in the URL, so Back, a reload and a shared link open the same person. */
class InboxView extends React.Component {
  listRef = React.createRef();

  paneRef = React.createRef();

  constructor(props) {
    super(props);

    extendObservable(this, {
      highlighted: null,
      narrow: false,
      exportOpen: false,
      exporting: false,
      deleteOpen: false,
    });
    this.store = new InboxStore(props.router.attributes.id);

    this.set = action((values) => Object.assign(this, values));
    this.commitSelection = debounce((id) => this.select(id));
  }

  componentDidMount() {
    this.media = typeof window.matchMedia === 'function' ? window.matchMedia(NARROW_QUERY) : null;
    this.media?.addEventListener('change', this.handleMedia);
    this.set({ narrow: Boolean(this.media?.matches) });
    this.store.load(1);
    this.store.loadQuestions();
  }

  componentWillUnmount() {
    this.media?.removeEventListener('change', this.handleMedia);
    this.commitSelection.cancel();
    this.store.dispose();
  }

  handleMedia = (event) => this.set({ narrow: event.matches });

  get router() {
    return this.props.router;
  }

  get formId() {
    return this.router.attributes.id;
  }

  get selectedId() {
    return selectionFromAttribute(this.router.attributes.submission);
  }

  get options() {
    return this.router.route.options;
  }

  get locale() {
    return this.router.attributes.locale || document.documentElement.lang || undefined;
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selectedId) ?? null;
  }

  // Moving through people must not fill the Back button with every step.
  select(id) {
    this.commitSelection.cancel();
    this.set({ highlighted: null });
    const { submission, ...attributes } = this.router.attributes;
    this.router.redirect(this.router.route.name, id === null ? attributes : { ...attributes, submission: id });
  }

  // The URL and the pane follow after a debounce.
  get activeId() {
    return this.highlighted ?? this.selectedId;
  }

  handleListKeyDown = (event) => {
    const ids = this.store.rows.map((row) => row.id);
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      const next = moveSelection(ids, this.activeId, event.key === 'ArrowDown' ? 1 : -1);
      if (next !== null) {
        this.set({ highlighted: next });
        document.getElementById(this.optionId(next))?.scrollIntoView({ block: 'nearest' });
        this.commitSelection(next);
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
  };

  handlePaneKeyDown = (event) => {
    if (event.key === 'Escape' && !event.defaultPrevented) {
      event.preventDefault();
      if (this.narrow) {
        this.select(null);
      }
      window.requestAnimationFrame(() => this.listRef.current?.focus());
    }
  };

  // Their row is replaced in place, so the selection and the loaded pages stay.
  handleChanged = (row) => this.store.replaceRow(row, replaceRow);

  handleDelete = () => {
    const id = this.selectedId;
    const ids = this.store.rows.map((row) => row.id);
    const next = ids.length > 1 ? moveSelection(ids, id, ids.indexOf(id) === ids.length - 1 ? -1 : 1) : null;

    return removeSubmission(id).then(() => {
      this.set({ deleteOpen: false });
      this.select(next);
      this.store.load(1);
    });
  };

  handleExport = (format, query) => {
    this.set({ exporting: true });
    exportList(this.formId, format, query)
      .then((done) => this.set({ exporting: false, exportOpen: !done }));
  };

  putOnline = () => {
    requestOpen('general');
    this.router.navigate(SETTINGS_VIEW, { id: this.formId });
  };

  optionId(id) {
    return `hive-inbox-option-${id}`;
  }

  renderRows() {
    const now = Date.now();
    const { locale } = this;

    return h('ul', {
      ref: this.listRef,
      role: 'listbox',
      tabIndex: 0,
      'aria-label': t('list'),
      'aria-controls': this.showPane ? 'hive-inbox-pane' : undefined,
      'aria-activedescendant': this.activeId ? this.optionId(this.activeId) : undefined,
      'aria-busy': this.store.loading ? 'true' : undefined,
      className: styles.rows,
      onKeyDown: this.handleListKeyDown,
    }, this.store.rows.map((row) => h(InboxRow, {
      key: row.id,
      row,
      optionId: this.optionId(row.id),
      active: row.id === this.activeId,
      followUp: this.store.followUp,
      now,
      locale,
      onSelect: (id) => this.select(id),
    })));
  }

  renderPane() {
    return h(InboxPane, {
      ref: this.paneRef,
      id: this.selectedId,
      name: this.selectedRow ? rowTitle(this.selectedRow) : '',
      hasRows: this.store.rows.length > 0,
      narrow: this.narrow,
      editable: this.options.editable === true,
      deletable: this.options.deletable === true,
      onKeyDown: this.handlePaneKeyDown,
      onBack: () => this.select(null),
      onChanged: this.handleChanged,
      onDelete: () => this.set({ deleteOpen: true }),
    });
  }

  get showPane() {
    // Narrow screens show the list or the pane, not both.
    return this.narrow ? this.selectedId !== null : this.selectedId !== null || this.store.rows.length > 0;
  }

  render() {
    const showPane = this.showPane;
    const showList = !this.narrow || this.selectedId === null;

    return h(React.Fragment, null,
      h('div', { className: classNames(styles.inbox, this.narrow && styles.narrow), 'data-hive-screen': 'inbox' },
        showList ? h(InboxList, { store: this.store, locale: this.locale, onPutOnline: this.putOnline }, this.renderRows()) : null,
        showPane ? this.renderPane() : null),
      this.options.exportable
        ? h(ExportDialog, { formId: this.formId, open: this.exportOpen, loading: this.exporting, onCancel: () => this.set({ exportOpen: false }), onConfirm: this.handleExport })
        : null,
      h(ConsequenceDialog, {
        open: this.deleteOpen,
        title: t('delete.title'),
        consequences: [t('delete.consequence', { name: this.selectedRow ? rowTitle(this.selectedRow) : '' })],
        irreversibleText: t('delete.irreversible'),
        action: t('delete.confirm'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: t('delete.error'),
        onConfirm: this.handleDelete,
        onCancel: () => this.set({ deleteOpen: false }),
      }));
  }
}

export default withToolbar(observer(InboxView), function () {
  const items = [];
  if (this.options.exportable) {
    items.push({ type: 'button', label: t('download_list'), icon: 'su-download', loading: this.exporting, disabled: this.exporting, onClick: () => this.set({ exportOpen: true }) });
  }

  return { items };
});
