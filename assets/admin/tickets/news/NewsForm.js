import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { getJson } from '../../shared/request';
import { Button, Card, ConsequenceDialog, FieldLabel, formatMoney, Hint, PillChoices, SectionHeader, Select, SwitchRow, TextArea, TextInput } from '../../shared/ui';
import { dayOf } from '../event/timesModel';
import { hoursOf } from '../event/hours';
import styles from '../Tickets.scss';
import { isReady, newNews, reachOf, sentAs, timesFor } from './newsModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.news.${key}`, parameters);

/** Writes to who has a ticket. It says how many that are before anybody hears anything. */
export default class NewsForm extends React.Component {
  state = { news: newNews(this.props.time), day: this.props.day ?? dayOf(new Date()), times: null, reach: null, asking: false };

  componentDidMount() {
    this.count();
    if (this.state.news.to === 'time') {
      this.look(this.state.day);
    }
  }

  componentWillUnmount() {
    this.gone = true;
  }

  count = () => {
    const query = reachOf(this.state.news);
    this.setState({ reach: null });
    if (query !== null) {
      getJson(`${this.props.url}/news/reach${query}`).then((reach) => !this.gone && query === reachOf(this.state.news) && this.setState({ reach }), this.props.onError);
    }
  };

  look = (day) => {
    this.setState({ day, times: null });
    if (day !== '') {
      getJson(`${this.props.url}/times?from=${day}&until=${day}`).then(({ times }) => !this.gone && this.state.day === day && this.setState({ times }), this.props.onError);
    }
  };

  change = (values) => this.setState(({ news }) => ({ news: { ...news, ...values } }));

  aim = (values) => this.setState(({ news }) => ({ news: { ...news, ...values } }), () => {
    this.count();
    if (values.to === 'time' && this.state.times === null) {
      this.look(this.state.day);
    }
  });

  send = () => this.props.onSend(sentAs(this.state.news, this.props.about)).then(() => {
    if (!this.gone) {
      this.setState({ asking: false, news: newNews() }, this.count);
    }
  });

  consequences() {
    const { news, reach } = this.state;
    const { about } = this.props;
    const money = formatMoney(reach.worthMinor, about.currency, interfaceLocale());

    return [
      t('will_tell', { count: reach.registrations }),
      reach.unknown > 0 && t('will_not_tell', { count: reach.unknown }),
      news.callsOff && reach.tickets > 0 && t('will_cancel', { count: reach.tickets }),
      news.callsOff && reach.worthMinor > 0 && (sentAs(news, about).givesBack ? t('will_give_back', { amount: money }) : t('will_not_give_back')),
    ].filter(Boolean);
  }

  renderAudience() {
    const { news, day, times } = this.state;
    const { about } = this.props;
    const choices = [{ value: 'all', label: t('to_all') }, !news.callsOff && about.kinds.length > 1 && { value: 'kind', label: t('to_kind') }, about.usesTimes && { value: 'time', label: t('to_time') }].filter(Boolean);

    return h(React.Fragment, null,
      choices.length > 1 && h(PillChoices, { name: 'hive-news-to', legend: t('to'), value: news.to, onChange: (to) => this.aim({ to }), choices }),
      news.to === 'kind' && h('div', { className: styles.field },
        h(FieldLabel, { htmlFor: 'hive-news-kind' }, t('to_kind')),
        h(Select, { id: 'hive-news-kind', value: news.kind, items: about.kinds.map((kind) => ({ value: kind.id, label: kind.name })), onChange: (kind) => this.aim({ kind }) })),
      news.to === 'time' && h('div', { className: styles.fields },
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-news-day' }, t('day')),
          h(TextInput, { id: 'hive-news-day', type: 'date', value: day, onChange: ({ target }) => this.look(target.value) })),
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-news-time' }, translate('yiggle_hive.tickets.time.time')),
          h(Select, { id: 'hive-news-time', value: news.time, items: timesFor(times, news.callsOff).map((time) => ({ value: time.id, label: [time.partName, hoursOf(time)].filter(Boolean).join(': ') })), onChange: (time) => this.aim({ time }) }))));
  }

  renderOff() {
    const { news } = this.state;
    const { about } = this.props;

    return about.mayCallOff && !about.calledOff && h('div', { className: styles.stack },
      h(SwitchRow, { id: 'hive-news-off', label: news.to === 'time' ? t('off_time') : t('off'), describedBy: 'hive-news-off-hint', checked: news.callsOff, onChange: (callsOff) => this.aim({ callsOff, to: news.to === 'kind' ? 'all' : news.to, time: callsOff && this.state.times !== null && !timesFor(this.state.times, true).some((time) => time.id === news.time) ? null : news.time }) }),
      h(Hint, { id: 'hive-news-off-hint' }, t('off_text')),
      news.callsOff && about.mayGiveBack && h(SwitchRow, { id: 'hive-news-back', label: t('give_back'), describedBy: 'hive-news-back-hint', checked: news.givesBack, onChange: (givesBack) => this.change({ givesBack }) }),
      news.callsOff && h(Hint, { id: 'hive-news-back-hint' }, about.mayGiveBack ? t('give_back_text') : t('give_back_no')));
  }

  render() {
    const { news, reach, asking } = this.state;

    return h(Card, { as: 'section' },
      h(SectionHeader, { title: t('write'), help: t('write_text') }),
      h('div', { className: styles.stack },
        this.renderAudience(),
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-news-subject' }, t('subject')),
          h(TextInput, { id: 'hive-news-subject', value: news.subject, maxLength: 190, onChange: ({ target }) => this.change({ subject: target.value }) })),
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-news-text' }, t('text')),
          h(TextArea, { id: 'hive-news-text', rows: 8, value: news.text, onChange: ({ target }) => this.change({ text: target.value }) })),
        this.renderOff(),
        h('p', { className: styles.sub, role: 'status' }, reach === null ? '' : t('reach', { count: reach.registrations })),
        h('p', { className: styles.presses }, h(Button, { variant: 'primary', icon: 'mail', disabled: !isReady(news, reach), onClick: () => this.setState({ asking: true }) }, news.callsOff ? t('send_off') : t('send')))),
      asking && reach !== null && h(ConsequenceDialog, {
        open: true,
        title: news.callsOff ? t('sure_off') : t('sure'),
        consequences: this.consequences(),
        irreversibleText: t('no_way_back'),
        action: news.callsOff ? t('send_off') : t('send'),
        cancelText: translate('yiggle_hive.tickets.event.cancel'),
        errorText: translate('yiggle_hive.admin.request_failed'),
        onConfirm: this.send,
        onCancel: () => this.setState({ asking: false }),
      }));
  }
}
