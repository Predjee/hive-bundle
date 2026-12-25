import React from 'react';
import { observer } from 'mobx-react';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { StatusBadge } from '../shared/ui';
import { Workspace, WorkspaceEmpty, WorkspaceList, WorkspacePane, WorkspaceRow, WorkspaceRows, WorkspaceSelection } from '../shared/workspace';
import { moment } from '../shop/orders/orderListState';
import SubmissionDetail from '../submission/SubmissionDetail';
import ActivityStore from './ActivityStore';
import ContactMerging from './ContactMerging';
import MailConsentStatus from './MailConsentStatus';
import { activityBadge } from './activityState';

// Sulu's own list of people.
const CONTACTS_VIEW = 'sulu_contact.contacts_list';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.crm.activity.${key}`, parameters);

function ActivityRow({ row, optionId, active, locale, onSelect }) {
  const badge = activityBadge(row);

  return h(WorkspaceRow, {
    id: row.id,
    optionId,
    active,
    onSelect,
    title: row.title,
    sub: row.reference,
    detail: h('time', { dateTime: row.sentAt }, moment(row.sentAt, locale)),
    amount: row.amount,
    badge: badge ? h(StatusBadge, badge) : null,
  });
}

/** Everything one contact sent and bought, beside the one that is chosen: a tab of Sulu's contact. */
class ContactActivityView extends React.Component {
  constructor(props) {
    super(props);
    this.store = new ActivityStore(props.router.attributes.id);
    this.selection = new WorkspaceSelection(props.router, 'submission', 'hive-contact-activity');
  }

  componentDidMount() {
    this.selection.mount();
    this.store.load(1);
  }

  componentWillUnmount() {
    this.selection.dispose();
    this.store.dispose();
  }

  renderRows(hasPane) {
    const locale = interfaceLocale();

    return h(WorkspaceRows, {
      selection: this.selection,
      rows: this.store.rows,
      label: t('list'),
      loading: this.store.loading,
      hasPane,
      renderRow: (row, rowProps) => h(ActivityRow, { ...rowProps, key: row.id, row, locale }),
    });
  }

  renderPerson() {
    const { contactId, mergedInto, merged, mailConsent } = this.store;
    const shared = { contactId, editable: this.props.router.route.options.mergeable === true, onChanged: () => this.store.load(1) };

    return h(React.Fragment, null,
      h(ContactMerging, { ...shared, mergedInto, merged }),
      h(MailConsentStatus, { ...shared, consent: mailConsent }));
  }

  render() {
    const { store, selection } = this;
    const hasRows = store.rows.length > 0;
    const id = selection.selectedId;
    const row = store.rows.find((one) => one.id === id);
    const empty = !store.loading && !store.failed && !hasRows ? h(WorkspaceEmpty, { message: t('empty'), next: t('empty_next') }) : null;

    return h(Workspace, {
      selection,
      screen: 'contact-activity',
      hasRows,
      list: h(WorkspaceList, { store, label: t('list'), chipsLabel: t('views'), empty, tokens: this.renderPerson() }, this.renderRows(selection.showsPane(hasRows))),
      pane: h(WorkspacePane, { selection, label: row?.title ?? t('pane'), hint: t('pick_one'), hasRows },
        id ? h(SubmissionDetail, { key: id, id, name: row?.title ?? '', editable: this.props.router.route.options.editable === true, deletable: false, onChanged: () => store.load(1) }) : null),
    });
  }
}

export default withToolbar(observer(ContactActivityView), function () {
  return { backButton: { onClick: () => this.props.router.restore(CONTACTS_VIEW) } };
});
