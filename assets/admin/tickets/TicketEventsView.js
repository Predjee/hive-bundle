import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import { getJson } from '../shared/request';
import { Badge, Button, Card, EmptyState, ListFrame, Note } from '../shared/ui';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.${key}`, parameters);

const DOOR_VIEW = 'yiggle_hive.tickets.door';
const EVENT_VIEW = 'yiggle_hive.tickets.event';
const NEW_VIEW = 'yiggle_hive.tickets.new';

/** What there are tickets for. */
class TicketEventsView extends React.Component {
  state = { events: null, error: null };

  componentDidMount() {
    this.load();
  }

  componentWillUnmount() {
    this.gone = true;
  }

  get setsUp() {
    return this.props.router.route.options.setsUp === true;
  }

  load = () => getJson('/admin/api/hive/tickets').then(({ events }) => !this.gone && this.setState({ events, error: null }), (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') }));

  start = () => this.props.router.navigate(NEW_VIEW);

  renderEvent = (event) => h('li', { key: event.id, className: styles.person },
    h('span', { className: styles.what },
      h('strong', null, event.title),
      event.calledOff && h('span', { className: styles.badges }, h(Badge, { tone: 'danger' }, t('called_off'))),
      h('span', { className: styles.sub }, t('counter_today', { in: event.in, all: event.made }))),
    h('span', { className: styles.presses },
      this.setsUp && h(Button, { onClick: () => this.props.router.navigate(EVENT_VIEW, { id: event.id }) }, t('set_up')),
      this.props.router.route.options.scans === true && h(Button, { variant: 'primary', onClick: () => this.props.router.navigate(DOOR_VIEW, { id: event.id }) }, t('open'))));

  renderEvents(events) {
    const past = events.filter((event) => event.over);
    const coming = events.filter((event) => !event.over);

    return h('div', { className: styles.stack },
      coming.length > 0 && h(Card, null, h('ul', { className: styles.list }, coming.map(this.renderEvent))),
      past.length > 0 && h('details', { open: coming.length === 0 },
        h('summary', { className: styles.summary }, t('past', { count: past.length })),
        h(Card, null, h('ul', { className: styles.list }, past.map(this.renderEvent)))));
  }

  render() {
    const { events, error } = this.state;
    if (error !== null) {
      return h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }
    if (events === null) {
      return h(Loader);
    }

    return h(ListFrame, null, events.length === 0
      ? h(EmptyState, { title: t('nothing'), text: t('nothing_text'), action: this.setsUp && h(Button, { variant: 'primary', onClick: this.start }, t('new')) })
      : this.renderEvents(events));
  }
}

export default withHelp(TicketEventsView, function () {
  return {
    items: [
      this.setsUp && { type: 'button', label: t('new'), icon: 'su-plus-circle', onClick: this.start },
      { type: 'button', label: t('refresh'), icon: 'su-sync', onClick: this.load },
    ].filter(Boolean),
  };
});
