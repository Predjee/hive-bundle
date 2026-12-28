import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import openSignedPage from '../../shared/openSignedPage';
import { requestOpen } from '../../shared/sectionRequest';
import { ConsequenceDialog } from '../../shared/ui';
import { RowMarks, WorkStoppedNote, Workspace, WorkspacePane, WorkspaceRows, WorkspaceSelection, nextAfterRemoval } from '../../shared/workspace';
import ExportDialog from '../ExportDialog';
import SubmissionDetail from '../SubmissionDetail';
import InboxList from './InboxList';
import InboxRow from './InboxRow';
import InboxStore from './InboxStore';
import { exportList } from './inboxExport';
import InboxBatchDialog from './InboxBatchDialog';
import { markHandled, removeSubmission, removeSubmissions } from './inboxRequests';
import { rowTitle } from './inboxState';
import { interfaceLocale } from '../../shared/interfaceLocale';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);

const SETTINGS_VIEW = 'yiggle_hive.form_edit.details';

/** The submissions of one form beside the chosen person's answers; the person is the `submission` attribute. */
class InboxView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, {
      exportOpen: false,
      exporting: false,
      deleteOpen: false,
      deleteError: null,
      batchDeleteOpen: false,
    });
    this.marks = new RowMarks();
    this.store = new InboxStore(props.router.attributes.id);
    this.selection = new WorkspaceSelection(props.router, 'submission', 'hive-inbox');

    this.set = action((values) => Object.assign(this, values));
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
    this.store.loadQuestions();
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  get formId() {
    return this.props.router.attributes.id;
  }

  get options() {
    return this.props.router.route.options;
  }

  /** For dates and amounts: the language the editor works in. */
  get locale() {
    return interfaceLocale();
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selection.selectedId) ?? null;
  }

  handleDelete = () => {
    const id = this.selection.selectedId;
    const next = nextAfterRemoval(this.store.rows.map((row) => row.id), id);

    return removeSubmission(id).then(() => {
      this.set({ deleteOpen: false });
      this.selection.select(next);
      this.store.load(1);
    }, (error) => {
      this.set({ deleteError: error.message || null });
      throw error;
    });
  };

  runBatch = (send) => this.marks.run(send).then((result) => {
    snackbarStore.add({ type: 'success', text: result.message }, 5000);
    this.set({ batchDeleteOpen: false });
    this.selection.select(null);
    this.store.load(1);
  });

  batchFailed = (error) => snackbarStore.add({ type: 'error', text: error.message || translate('yiggle_hive.admin.request_failed') }, 6000);

  get batchActions() {
    const { editable, deletable } = this.options;

    return [
      editable && this.store.followUp ? { key: 'handled', icon: 'check', label: t('batch.handled'), onClick: () => this.runBatch((ids) => markHandled(ids, true)).catch(this.batchFailed) } : null,
      deletable ? { key: 'delete', icon: 'trash', label: t('batch.delete'), onClick: () => this.set({ batchDeleteOpen: true }) } : null,
    ].filter(Boolean);
  }

  handleExport = (format, query) => {
    this.set({ exporting: true });
    exportList(this.formId, format, query)
      .then((done) => this.set({ exporting: false, exportOpen: !done }));
  };

  putOnline = () => {
    requestOpen('general');
    this.props.router.navigate(SETTINGS_VIEW, { id: this.formId });
  };

  renderRows(hasPane) {
    const now = Date.now();
    const { locale } = this;

    return h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('list'),
      loading: this.store.loading,
      hasPane,
      marks: this.marks,
      renderRow: (row, rowProps) => h(InboxRow, { ...rowProps, key: row.id, row, followUp: this.store.followUp, now, locale }),
    });
  }

  renderPane() {
    const id = this.selection.selectedId;
    const name = this.selectedRow ? rowTitle(this.selectedRow) : '';

    return h(WorkspacePane, { selection: this.selection, label: name || t('pane'), hint: t('pick_someone'), hasRows: this.store.rows.length > 0 },
      id ? h(SubmissionDetail, {
        key: id,
        id,
        name,
        editable: this.options.editable === true,
        deletable: this.options.deletable === true,
        onChanged: (row) => this.store.replaceRow(row),
        onDelete: () => this.set({ deleteOpen: true, deleteError: null }),
      }) : null);
  }

  render() {
    const hasRows = this.store.rows.length > 0;

    return h(React.Fragment, null,
      h(WorkStoppedNote),
      h(Workspace, {
        selection: this.selection,
        screen: 'inbox',
        hasRows,
        list: h(InboxList, { store: this.store, locale: this.locale, onPutOnline: this.putOnline, batch: this.batchActions.length > 0 ? { marks: this.marks, actions: this.batchActions } : null }, this.renderRows(this.selection.showsPane(hasRows))),
        pane: this.renderPane(),
      }),
      this.options.exportable
        ? h(ExportDialog, { formId: this.formId, open: this.exportOpen, loading: this.exporting, onCancel: () => this.set({ exportOpen: false }), onConfirm: this.handleExport })
        : null,
      h(InboxBatchDialog, { open: this.batchDeleteOpen, count: this.marks.ids.length, onConfirm: () => this.runBatch(removeSubmissions), onCancel: () => this.set({ batchDeleteOpen: false }) }),
      h(ConsequenceDialog, {
        open: this.deleteOpen,
        title: t('delete.title'),
        consequences: [t('delete.consequence', { name: this.selectedRow ? rowTitle(this.selectedRow) : '' })],
        irreversibleText: t('delete.irreversible'),
        action: t('delete.confirm'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: this.deleteError || t('delete.error'),
        onConfirm: this.handleDelete,
        onCancel: () => this.set({ deleteOpen: false }),
      }));
  }
}

export default withHelp(observer(InboxView), function () {
  const items = [];
  if (this.options.editable) {
    items.push({ type: 'button', label: translate('yiggle_hive.submission.assisted.button'), icon: 'su-plus-circle', onClick: () => openSignedPage(`/admin/api/hive/forms/${encodeURIComponent(this.formId)}/entry-link`) });
  }
  if (this.options.exportable) {
    items.push({ type: 'button', label: t('download_list'), icon: 'su-download', loading: this.exporting, disabled: this.exporting, onClick: () => this.set({ exportOpen: true }) });
  }

  return { items };
});
