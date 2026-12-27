import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { routeRegistry } from 'sulu-admin-bundle/services/Router';
import { translate } from 'sulu-admin-bundle/utils';
import { requestOpen } from '../../shared/sectionRequest';
import { Badge, Button, Card, DashboardFrame, EmptyState, FullWidth, Icon, SectionHeader } from '../../shared/ui';
import {
  SUBMISSIONS_VIEW,
  TAB_VIEWS,
  isEmptyForm,
  latestSubmissionsOf,
  registrationsOf,
  summaryGroups,
  viewOf,
  warningsOf,
} from './overviewModel';
import RowBadge from '../../submission/inbox/RowBadge';
import classes from './FormOverview.scss';
import { withHelp } from '../../shared/help';
import { interfaceDate } from '../../shared/interfaceLocale';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.overview.${key}`, parameters);

const TAB_TITLES = {
  settings: 'yiggle_hive.form.tabs.settings',
  emails: 'yiggle_hive.form.tabs.email',
  payment: 'yiggle_hive.commerce.tabs.payment',
};

// A tab the user may not open (e.g. *Payment* without payment rights) has no view, so it gets no link.
const reachable = (view) => view !== null && Object.prototype.hasOwnProperty.call(routeRegistry.getAll(), view);

const rowClass = (index) => (index === 0 ? `${classes.row} ${classes.firstRow}` : classes.row);

const LinkButton = ({ label, description, variant = 'secondary', onClick }) => h(Button, {
  variant,
  small: true,
  'aria-label': description ? `${label}: ${description}` : undefined,
  onClick,
}, label);

/** Every block is left out when the user may not see it. */
class FormOverview extends React.Component {
  constructor(props) {
    super(props);
    // By reference: a deep MobX 4 observable turns the arrays into array-likes that fail Array.isArray.
    extendObservable(this, { data: null, failed: false, loading: false }, { data: observable.ref });
    this.setResult = action((data, failed) => {
      this.data = data;
      this.failed = failed;
      this.loading = false;
    });
    this.setLoading = action(() => {
      this.loading = true;
    });
  }

  componentDidMount() {
    this.load();
  }

  get formId() {
    return this.props.router?.attributes?.id;
  }

  load = () => {
    if (this.loading || !this.formId) {
      return;
    }

    this.setLoading();
    fetch(`/admin/api/hive/forms/${encodeURIComponent(this.formId)}/overview`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }

        return response.json();
      })
      .then((data) => this.setResult(data, false))
      .catch(() => this.setResult(null, true));
  };

  open(view, section = null, attributes = null) {
    if (!view) {
      return;
    }
    requestOpen(section);
    this.props.router.navigate(view, attributes ?? { id: this.formId });
  }

  renderStatus(data) {
    const online = data.status === 'online';
    const opensLater = data.openFrom && new Date(data.openFrom) > new Date();

    return h(Card, null,
      h(SectionHeader, { title: t('status_title') }),
      h('div', { className: classes.status },
        h(Badge, { tone: online ? 'success' : 'warning' }, translate(online ? 'yiggle_hive.form.status_online' : 'yiggle_hive.form.status_draft')),
        opensLater ? h('span', { className: classes.muted }, t('opens_on', { date: interfaceDate(data.openFrom) })) : null,
        h('span', { className: classes.muted }, data.openUntil ? t('closes_on', { date: interfaceDate(data.openUntil) }) : t('never_closes'))));
  }

  renderWarnings(warnings) {
    return h(FullWidth, null, h('section', { 'aria-labelledby': 'hive-overview-warnings' },
      h(Card, null,
        h(SectionHeader, { id: 'hive-overview-warnings', title: t('warnings_title') }),
        warnings.length === 0
          ? h('p', { className: classes.allClear }, h(Icon, { name: 'check' }), t('no_warnings'))
          : h('ul', { className: classes.warnings }, warnings.map((warning) => h('li', { key: `${warning.key}-${warning.section ?? ''}`, className: classes.warning },
            h(Icon, { name: 'alert' }),
            h('span', { className: classes.warningText }, translate(warning.key, warning.parameters)),
            reachable(warning.view) ? h(LinkButton, { label: t('fix'), description: translate(warning.key, warning.parameters), onClick: () => this.open(warning.view, warning.section, warning.attributes) }) : null))))));
  }

  renderRegistrations(registrations) {
    return h(Card, { className: classes.fill },
      h(SectionHeader, { title: t('registrations_title') }),
      h('p', { className: classes.figure }, registrations.max === null
        ? t('registrations_count', { taken: registrations.taken })
        : t('registrations_of_max', { taken: registrations.taken, max: registrations.max })));
  }

  renderLatest(latest) {
    const canOpen = reachable(SUBMISSIONS_VIEW);

    return h(Card, { className: classes.fill },
      h(SectionHeader, { title: t('latest_title') }),
      latest.items.length === 0
        ? h('p', { className: classes.muted }, t('latest_empty'))
        : h('ul', { className: classes.list }, latest.items.map((item, index) => h('li', { key: item.id, className: `${rowClass(index)} ${classes.noWrap}` },
          h('span', { className: classes.submission },
            typeof item.person === 'string' && canOpen
              ? h(LinkButton, { label: item.person, variant: 'ghost', onClick: () => this.open(SUBMISSIONS_VIEW, null, { id: this.formId, submission: item.id }) })
              : h('span', null, item.person ?? interfaceDate(item.createdAt)),
            typeof item.person === 'string'
              ? h('span', { className: classes.submissionDate }, interfaceDate(item.createdAt))
              : null),
          h(RowBadge, { row: item.row ?? { submissionStatus: item.status } })))),
      latest.total > 0 && canOpen
        ? h('div', { className: classes.more }, h(LinkButton, { label: t('all_submissions', { count: latest.total }), variant: 'secondary', onClick: () => this.open(SUBMISSIONS_VIEW) }))
        : null);
  }

  renderSummaries(groups) {
    if (groups.length === 0) {
      return null;
    }

    return h(FullWidth, null, h('section', { 'aria-labelledby': 'hive-overview-settings' },
      h(Card, null,
        h(SectionHeader, { id: 'hive-overview-settings', title: t('settings_title') }),
        groups.map((group) => h('div', { key: group.tab },
          h('h5', { className: classes.groupTitle }, TAB_TITLES[group.tab] ? translate(TAB_TITLES[group.tab]) : t('other_tab')),
          h('ul', { className: classes.list }, group.sections.map((entry, index) => {
            const sentence = translate(entry.key, entry.parameters);
            const view = viewOf(group.tab);
            const canChange = reachable(view);

            return h('li', { key: entry.section, className: rowClass(index) },
              h('p', { className: classes.text }, sentence),
              canChange ? h(LinkButton, { label: t('change'), description: sentence, onClick: () => this.open(view, entry.section) }) : null);
          })))))));
  }

  renderEmpty() {
    return h(FullWidth, null, h('section', null,
      h(Card, null,
        h(EmptyState, {
          title: t('empty_title'),
          text: t('empty_text'),
          action: reachable(TAB_VIEWS.steps) ? h(Button, { variant: 'primary', icon: 'plus', onClick: () => this.open(TAB_VIEWS.steps) }, t('add_first')) : null,
        }))));
  }

  render() {
    const { data, failed } = this;
    if (!data) {
      return failed ? h('div', { role: 'alert', className: classes.error }, t('load_error')) : h(Loader);
    }

    const empty = isEmptyForm(data);
    const registrations = registrationsOf(data);
    const latest = latestSubmissionsOf(data);
    // The empty state already says what to do first, so the "no steps" warning would only repeat it.
    const warnings = warningsOf(data).filter((warning) => !(empty && warning.view === TAB_VIEWS.steps));

    return h(DashboardFrame, { 'data-hive-screen': 'overview' },
      empty ? this.renderEmpty() : null,
      this.renderWarnings(warnings),
      // One row: status and registrations take a third, the latest submissions the rest, both as tall as the row.
      h(FullWidth, null, h('div', { className: classes.split },
        h('div', { className: classes.column },
          this.renderStatus(data),
          !empty && registrations ? this.renderRegistrations(registrations) : null),
        !empty && latest ? this.renderLatest(latest) : null)),
      this.renderSummaries(summaryGroups(data.summaries)));
  }
}

export default withHelp(observer(FormOverview), function () {
  return { items: [] };
});
