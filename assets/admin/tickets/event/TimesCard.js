import React from 'react';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { getJson, sendForJson } from '../../shared/request';
import { Button, Card, FieldLabel, Hint, MoneyInput, Note, PillChoices, SectionHeader, SwitchRow, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { numberOf } from './eventModel';
import TimeRow from './TimeRow';
import { ALL_DAY, dayOf, weekdays } from './timesModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const field = (id, label, input, hint = null) => h('div', { className: styles.field }, h(FieldLabel, { htmlFor: id }, label), h(TextInput, { id, ...input }), hint && h(Hint, null, hint));

/** The times people choose: made for a whole period at once, then each day to look at and change. */
export default class TimesCard extends React.Component {
  state = {
    day: dayOf(new Date()), times: null, error: null, busy: false,
    plan: { from: dayOf(new Date()), until: dayOf(new Date()), weekdays: [], starts: '10:00', ends: '17:00', minutes: 60, places: 20, surcharge: null, changesOthers: false, allDay: false },
  };

  componentDidMount() {
    this.load();
  }

  componentDidUpdate(before) {
    if (before.id !== this.props.id) {
      this.load();
    }
  }

  componentWillUnmount() {
    this.gone = true;
  }

  get url() {
    return `/admin/api/hive/ticket-events/${this.props.id}/times`;
  }

  load = (day = this.state.day) => {
    this.setState({ day });
    if (this.props.id !== undefined && day !== '') {
      getJson(`${this.url}?from=${day}&until=${day}`).then(({ times }) => !this.gone && this.state.day === day && this.setState({ times, error: null }), this.fail);
    }
  };

  fail = (error) => !this.gone && this.setState({ busy: false, error: error.message || translate('yiggle_hive.admin.request_failed') });

  plan = (values) => this.setState(({ plan }) => ({ plan: { ...plan, ...values } }));

  make = () => {
    const { plan } = this.state;
    this.setState({ busy: true, error: null });
    sendForJson('POST', this.url, plan.allDay ? { ...plan, ...ALL_DAY } : plan).then(({ added }) => {
      snackbarStore.add({ type: 'success', text: t('times_made', { count: added }) }, 4000);
      this.setState({ busy: false });
      this.load(plan.from);
    }, this.fail);
  };

  offer = (time, values) => {
    const changed = { ...time, ...values };
    this.setState(({ times }) => ({ times: times.map((one) => (one.id === time.id ? changed : one)) }));
    window.clearTimeout(this.timers[time.id]);
    this.timers[time.id] = window.setTimeout(() => sendForJson('PUT', `${this.url}/${time.id}`, { places: changed.places, surcharge: changed.surcharge }).catch(this.fail), 500);
  };

  timers = {};

  move = (time, { from, until }) => sendForJson('PUT', `${this.url}/${time.id}`, { places: time.places, surcharge: time.surcharge, from, until }).then(() => {
    snackbarStore.add({ type: 'success', text: t('times_moved') }, 4000);
    this.load(from.slice(0, 10));
  }, this.fail);

  remove = (times) => sendForJson('DELETE', this.url, { ids: times.map((time) => time.id) }).then(({ removed }) => {
    snackbarStore.add({ type: removed > 0 ? 'success' : 'warning', text: t('times_removed', { count: removed }) }, 4000);
    this.load();
  }, this.fail);

  renderPlan() {
    const { plan, busy } = this.state;
    const text = (key, label, type) => field(`hive-times-${key}`, label, { type, value: plan[key], onChange: ({ target }) => this.plan({ [key]: target.value }) });
    const number = (key, label) => field(`hive-times-${key}`, label, { type: 'number', min: 0, value: plan[key] ?? '', onChange: ({ target }) => this.plan({ [key]: numberOf(target.value) }) });

    return h('div', { className: styles.record },
      h('div', { className: styles.fields }, text('from', t('times_from'), 'date'), text('until', t('times_until'), 'date')),
      h(PillChoices, { name: 'hive-times-weekdays', legend: t('times_weekdays'), multiple: true, value: plan.weekdays, onChange: (days) => this.plan({ weekdays: days }), choices: weekdays(interfaceLocale()) }),
      h(SwitchRow, { id: 'hive-times-all-day', label: t('times_whole_day'), checked: plan.allDay, onChange: (allDay) => this.plan({ allDay }) }),
      h('div', { className: styles.fields }, ...(plan.allDay ? [] : [text('starts', t('times_starts'), 'time'), text('ends', t('times_ends'), 'time'), number('minutes', t('times_minutes'))]), number('places', t('times_places')),
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-times-surcharge' }, t('times_surcharge')),
          h(MoneyInput, { id: 'hive-times-surcharge', value: plan.surcharge ?? undefined, currency: this.props.currency, locale: interfaceLocale(), onChange: (surcharge) => this.plan({ surcharge: surcharge ?? null }) }),
          h(Hint, null, t('times_surcharge_text')))),
      h(SwitchRow, { id: 'hive-times-others', label: t('times_others'), checked: plan.changesOthers, onChange: (changesOthers) => this.plan({ changesOthers }) }),
      h(Button, { loading: busy, disabled: busy, onClick: this.make }, t('times_make')));
  }

  renderDay() {
    const { day, times } = this.state;

    return h('div', { className: styles.record },
      field('hive-times-day', t('times_day'), { type: 'date', value: day, onChange: ({ target }) => this.load(target.value) }),
      times?.length === 0 && h('p', { className: styles.sub, role: 'status' }, t('times_none')),
      h('ul', { className: styles.list }, (times ?? []).map((time) => h(TimeRow, { key: `${time.id} ${time.from} ${time.until}`, time, currency: this.props.currency, onChange: (values) => this.offer(time, values), onMove: (moved) => this.move(time, moved), onRemove: () => this.remove([time]), onTell: () => this.props.onTell(time) }))),
      times?.some((time) => time.taken === 0) && h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: () => this.remove(times) }, t('times_remove_day')));
  }

  render() {
    const { id, daysAhead, changeHours, onOffer } = this.props;
    const { error } = this.state;

    return h(Card, { as: 'section' },
      h(SectionHeader, { title: t('times'), help: t('times_text') }),
      error !== null && h(Note, { tone: 'attention' }, error),
      id === undefined ? h('p', { className: styles.sub }, t('times_first')) : h(React.Fragment, null, this.renderPlan(), this.renderDay()),
      field('hive-event-ahead', t('days_ahead'), { type: 'number', min: 0, value: daysAhead ?? '', onChange: ({ target }) => onOffer({ daysAhead: numberOf(target.value) }) }, t('days_ahead_text')),
      field('hive-event-change', t('change_hours'), { type: 'number', min: 0, value: changeHours ?? '', onChange: ({ target }) => onOffer({ changeHours: numberOf(target.value) }) }, t('change_hours_text')));
  }
}
