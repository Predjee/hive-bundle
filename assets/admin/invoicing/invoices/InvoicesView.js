import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { Workspace, WorkspacePane, WorkspaceRows, WorkspaceSelection } from '../../shared/workspace';
import InvoiceDetail from './InvoiceDetail';
import InvoiceList from './InvoiceList';
import InvoiceRow from './InvoiceRow';
import InvoiceStore from './InvoiceStore';
import { interfaceLocale } from '../../shared/interfaceLocale';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.invoices.${key}`, parameters);

/** Every invoice and credit note beside the chosen one as it was sent; the chosen one is the `invoice` attribute. */
class InvoicesView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new InvoiceStore();
    this.selection = new WorkspaceSelection(props.router, 'invoice', 'hive-invoices');
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  /** For dates and amounts: the language the editor works in. */
  get locale() {
    return interfaceLocale();
  }

  get selectedRow() {
    return this.store.rows.find((row) => row.id === this.selection.selectedId) ?? null;
  }

  get openSubmission() {
    const { router } = this.props;
    const { inboxView } = router.route.options;

    return inboxView ? (target) => router.navigate(inboxView, target) : null;
  }

  renderRows(hasPane) {
    const { locale } = this;

    return h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('list'),
      loading: this.store.loading,
      hasPane,
      renderRow: (row, rowProps) => h(InvoiceRow, { ...rowProps, key: row.id, row, locale }),
    });
  }

  render() {
    const hasRows = this.store.rows.length > 0;
    const id = this.selection.selectedId;

    return h(Workspace, {
      selection: this.selection,
      screen: 'invoices',
      hasRows,
      list: h(InvoiceList, { store: this.store, locale: this.locale }, this.renderRows(this.selection.showsPane(hasRows))),
      pane: h(WorkspacePane, { selection: this.selection, label: this.selectedRow?.number ?? t('pane'), hint: t('pick_one'), hasRows },
        id ? h(InvoiceDetail, { key: id, id, row: this.selectedRow, onOpenSubmission: this.openSubmission }) : null),
    });
  }
}

export default withHelp(observer(InvoicesView), () => ({ items: [] }));
