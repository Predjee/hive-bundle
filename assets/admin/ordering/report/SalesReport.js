import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { getJson } from '../../shared/request.js';
import { DashboardFrame, EmptyState, FullWidth, Note } from '../../shared/ui';
import CurrencyReport from './CurrencyReport';
import ReportControls from './ReportControls';
import { CUSTOM, isPeriod, mayMissOrders, periodOf, reportQuery } from './salesPeriods.js';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.sales_report.${key}`, parameters);

const ENDPOINT = '/admin/api/hive/sales-report';
const START = 'this_month';

const fileUrl = (format, question) => `${ENDPOINT}/orders.${format}?${reportQuery(question)}`;

function Notes({ report }) {
  return h(React.Fragment, null,
    report.hidesForms ? h(FullWidth, null, h(Note, null, t('hides_forms'))) : null,
    mayMissOrders(report) ? h(FullWidth, null, h(Note, null, t('may_miss', { years: report.keepYears }))) : null);
}

/** What was sold in a period and the VAT on it, per currency. */
class SalesReport extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { preset: START, basis: 'paid', ...periodOf(START), report: null, loading: false, failed: false }, { report: observable.ref });
    this.set = action((values) => Object.assign(this, values));
    this.load = this.load.bind(this);
    this.change = this.change.bind(this);
  }

  componentDidMount() {
    this.load();
  }

  change(values) {
    const period = values.preset && values.preset !== CUSTOM ? periodOf(values.preset) : {};
    this.set({ ...values, ...period });
    this.load();
  }

  load() {
    if (!isPeriod(this)) {
      return;
    }
    const query = reportQuery(this);
    this.asked = query;
    this.set({ loading: true, failed: false });
    const settle = (values) => (this.asked === query ? this.set({ ...values, loading: false }) : undefined);
    getJson(`${ENDPOINT}?${query}`).then((report) => settle({ report }), () => settle({ failed: true }));
  }

  render() {
    const { report, failed, preset, basis, from, until } = this;
    const locale = interfaceLocale();

    return h(DashboardFrame, {
      'data-hive-screen': 'sales-report',
      'aria-busy': this.loading ? 'true' : 'false',
      attention: h(ReportControls, { preset, basis, from, until, onChange: this.change }),
    },
    failed ? h(FullWidth, null, h('div', { role: 'alert' }, h(Note, { tone: 'attention' }, t('load_failed')))) : null,
    !report && !failed ? h(Loader) : null,
    report ? h(Notes, { report }) : null,
    report?.sales.length === 0 ? h(FullWidth, null, h(EmptyState, { title: t('empty'), text: t('empty_text') })) : null,
    (report?.sales ?? []).map((sales) => h(CurrencyReport, { key: sales.currency, sales, locale })));
  }
}

export default withHelp(observer(SalesReport), function () {
  const file = (format, label) => ({
    type: 'button',
    label,
    icon: 'su-download',
    disabled: !isPeriod(this) || !this.report?.sales.length,
    onClick: () => window.location.assign(fileUrl(format, this)),
  });

  return { items: [file('xlsx', t('export_xlsx')), file('csv', t('export_csv'))] };
});
