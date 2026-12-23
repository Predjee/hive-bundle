import React from 'react';
import { action, extendObservable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { userStore } from 'sulu-admin-bundle/stores';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Card, Icon, VisuallyHidden } from '../shared/ui';
import classes from './ProcessingOverview.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.processing.${key}`, parameters);

const ENDPOINT = '/admin/api/hive/processing';
const REFRESH_INTERVAL = 30000;

const TONES = {
  ok: { className: classes.toneOk, badge: 'success', icon: 'check' },
  unknown: { className: classes.toneUnknown, badge: 'neutral', icon: 'eye' },
  warning: { className: classes.toneWarning, badge: 'warning', icon: 'alert' },
  error: { className: classes.toneError, badge: 'danger', icon: 'alert' },
};

const tone = (status) => TONES[status] || TONES.unknown;

const formatDateTime = (value) =>
  new Date(value).toLocaleString(userStore.systemLocale || undefined, { dateStyle: 'medium', timeStyle: 'short' });

const formatTime = (value) =>
  new Date(value).toLocaleTimeString(userStore.systemLocale || undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit' });

const formatNumber = (value) => new Intl.NumberFormat(userStore.systemLocale || undefined).format(value);

function hintParameters(signal, data) {
  const { thresholds, transports } = data;

  switch (signal.key) {
    case 'queue':
      return { transport: transports.queue };
    case 'failed':
      return { transport: transports.failure };
    case 'worker':
      return { minutes: thresholds.workerMinutes };
    case 'unconfirmed':
      return { minutes: thresholds.unconfirmedMinutes };
    case 'open_payments':
      return { minutes: thresholds.openPaymentMinutes, days: thresholds.openPaymentDays };
    default:
      return {};
  }
}

function SignalValue({ signal }) {
  if (signal.key === 'worker') {
    return h('div', { className: classes.valueSmall }, signal.at ? formatDateTime(signal.at) : t('never'));
  }

  return h('div', { className: classes.value }, signal.count === null ? t('unknown') : formatNumber(signal.count));
}

function SignalCard({ signal, data }) {
  const signalTone = tone(signal.status);
  const labelId = `hive-signal-${signal.key}`;

  const findings = signal.details?.length > 0;

  return h(Card, { as: 'section', 'aria-labelledby': labelId, className: findings ? classes.wide : undefined },
    h('div', { className: classes.card },
      h('div', { className: classes.cardHeader },
        h('h3', { id: labelId, className: classes.cardLabel }, t(`signal.${signal.key}.label`)),
        h(Badge, { tone: signalTone.badge, icon: signalTone.icon }, t(`status.${signal.status}`))),
      h(SignalValue, { signal }),
      h('p', { className: classes.hint }, t(`signal.${signal.key}.hint`, hintParameters(signal, data))),
      findings
        ? h('ul', { className: classes.details }, signal.details.map((line) => h('li', { key: line }, line)))
        : null));
}

function ThroughputTable({ throughput }) {
  const [day, week] = throughput;
  const rows = [
    ['registrations', (period) => period.registrations],
    // Payment rows are only sent when commerce is enabled.
    ...['paid', 'open', 'cancelled'].filter((key) => key in day).map((key) => [key, (period) => period[key]]),
    ...Object.keys(day.mails).map((type) => [`mail.${type}`, (period) => period.mails[type] || 0]),
  ];

  return h(Card, { flush: true, className: classes.tableCard }, h(
    'table',
    { className: classes.table },
    h(
      'thead',
      null,
      h(
        'tr',
        null,
        h('th', { className: classes.th, scope: 'col' }, h(VisuallyHidden, null, t('throughput.title'))),
        h('th', { className: `${classes.th} ${classes.number}`, scope: 'col' }, t('throughput.day')),
        h('th', { className: `${classes.th} ${classes.number}`, scope: 'col' }, t('throughput.week'))
      )
    ),
    h(
      'tbody',
      null,
      rows.map(([key, value]) =>
        h(
          'tr',
          { key },
          h('th', { className: `${classes.td} ${classes.rowHead}`, scope: 'row' }, t(`throughput.${key}`)),
          h('td', { className: `${classes.td} ${classes.number}` }, formatNumber(value(day))),
          h('td', { className: `${classes.td} ${classes.number}` }, formatNumber(value(week)))
        )
      )
    )
  ));
}

class ProcessingOverview extends React.Component {
  constructor(props) {
    super(props);

    extendObservable(this, { data: null, loading: false, failed: false });

    this.setResult = action((data, failed) => {
      this.data = data ?? this.data;
      this.failed = failed;
      this.loading = false;
    });
    this.setLoading = action(() => {
      this.loading = true;
    });
    this.load = this.load.bind(this);
  }

  componentDidMount() {
    this.load();
    this.interval = window.setInterval(this.load, REFRESH_INTERVAL);
  }

  componentWillUnmount() {
    window.clearInterval(this.interval);
  }

  load() {
    if (this.loading) {
      return;
    }

    this.setLoading();
    fetch(ENDPOINT, {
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
  }

  render() {
    const { data, failed } = this;

    if (!data) {
      return failed ? h('div', { role: 'alert', className: classes.error }, t('load_error')) : h(Loader);
    }

    const overallTone = tone(data.status);

    return h(
      'div',
      { className: classes.page, 'data-hive-screen': 'processing' },
      h(
        'div',
        { className: `${classes.banner} ${overallTone.className}`, role: 'status', 'aria-live': 'polite' },
        h('span', { className: classes.bannerIcon }, h(Icon, { name: overallTone.icon, size: 22 })),
        h(
          'div',
          null,
          h('h2', { className: classes.bannerTitle }, t(`overall.${data.status}`)),
          h(
            'div',
            { className: classes.bannerMeta },
            t('checked_at', { time: formatTime(data.checkedAt) }),
            failed ? ` · ${t('load_error')}` : null
          )
        )
      ),
      h(
        'div',
        { className: classes.grid },
        data.signals.map((signal) => h(SignalCard, { key: signal.key, signal, data }))
      ),
      h(
        'section',
        null,
        h('h2', { className: classes.sectionTitle }, t('throughput.title')),
        h(ThroughputTable, { throughput: data.throughput })
      )
    );
  }
}

export default withToolbar(observer(ProcessingOverview), function () {
  return {
    items: [
      {
        type: 'button',
        label: t('refresh'),
        icon: 'su-sync',
        loading: this.loading,
        disabled: this.loading,
        onClick: this.load,
      },
    ],
  };
});
