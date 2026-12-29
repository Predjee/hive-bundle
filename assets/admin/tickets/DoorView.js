import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import { getJson, sendForJson } from '../shared/request';
import { Button, Note, Page, PillChoices } from '../shared/ui';
import DoorPeople from './DoorPeople';
import DoorSale from './DoorSale';
import DoorScanner from './DoorScanner';
import DoorTime from './DoorTime';
import { counts, isOnce } from './doorCounts';
import { detailsOf, judged, judgedOut, mayBeOverruled, opensPart, partToCheck, ticketOf, withTicket, withVisit } from './doorModel';
import { doorPart, doorQueue, doorWay } from './doorQueue';
import { signal } from './doorSignals';
import { DoorSync } from './doorSync';
import { visitId } from './visitId';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.door.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';

const EVERY = 5000;

const GOOD = ['welcome', 'goodbye'];

const NOW = { return: 'yiggle_hive.tickets.door.now_inside', finish: 'yiggle_hive.tickets.door.now_on_the_way' };

const WAYS = {
  return: { in: 'yiggle_hive.tickets.door.way_in', out: 'yiggle_hive.tickets.door.way_out' },
  finish: { in: 'yiggle_hive.tickets.door.way_start', out: 'yiggle_hive.tickets.door.way_finish' },
};

const TROUBLE = { offline: 'yiggle_hive.tickets.door.offline', signed_out: 'yiggle_hive.tickets.door.signed_out' };

/** Minutes. */
const MOST_OFF = 2;

const NOTHING = { moment: null, parts: [], left: null };

/** One door. It answers from its own list and tells the server after, so a bad connection does not stop the queue. */
class DoorView extends React.Component {
  state = { list: null, chosen: doorPart.of(window.localStorage, this.props.router.attributes.id), way: doorWay.of(window.localStorage, this.props.router.attributes.id), error: null, trouble: null, answer: null, busy: false, selling: false, moving: null };

  componentDidMount() {
    this.sync = new DoorSync({
      url: this.url, get: getJson, send: sendForJson, queue: doorQueue(window.localStorage, this.id),
      change: (next) => this.setState(({ list }) => ({ list: next(list) })),
      contradicted: this.contradicted,
    });
    this.sync.open().then(this.tick, this.fail);
  }

  componentWillUnmount() {
    this.gone = true;
    this.sync.stop();
    window.clearTimeout(this.timer);
  }

  get id() {
    return this.props.router.attributes.id;
  }

  get url() {
    return `/admin/api/hive/tickets/${encodeURIComponent(this.id)}`;
  }

  get options() {
    return this.props.router.route.options;
  }

  get part() {
    return partToCheck(this.state.list, this.state.chosen, new Date());
  }

  fail = (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') });

  /** Whether this phone scans who goes. */
  get isOut() {
    return this.part.leaving !== 'free' && this.state.way === 'out';
  }

  tick = () => {
    window.clearTimeout(this.timer);
    this.sync.round().then(() => null, (error) => (error.status === 401 ? 'signed_out' : 'offline')).then((trouble) => {
      if (!this.gone) {
        this.setState({ trouble });
        this.timer = window.setTimeout(this.tick, EVERY);
      }
    });
  };

  /** Another door was first, or the ticket was cancelled a moment ago. */
  contradicted = (admission, ticket, visit) => {
    if (this.gone) {
      return;
    }
    if (this.state.answer?.visit === visit.visit) {
      this.answer(admission, ticket);
    } else {
      snackbarStore.add({ type: 'warning', text: t('contradicted', { name: ticket?.name ?? ticket?.reference ?? ticket?.label ?? '' }) }, 15000);
    }
  };

  answer(admission, ticket, visit = null) {
    signal(GOOD.includes(admission));
    const details = ticket === null ? NOTHING : detailsOf(this.state.list, this.part, ticket, admission, new Date());
    this.setState({ answer: { key: Date.now(), admission, ticket, visit, ...details } });
  }

  scan = (shown) => {
    const { list } = this.state;
    const ticket = ticketOf(list, shown);
    if (ticket === null) {
      this.ask(shown);

      return;
    }
    const admission = (this.isOut ? judgedOut : judged)(list, this.part, ticket, new Date());
    GOOD.includes(admission) ? this.pass(ticket) : this.answer(admission, ticket);
  };

  /** In, or out at a door that looks at who goes. */
  pass = (ticket, anyway = false, out = this.isOut) => {
    const visit = { visit: visitId(), ticket: ticket.id, part: this.part.id, at: new Date().toISOString(), anyway, out };
    this.sync.queue.add(visit);
    this.setState(({ list }) => ({ list: withVisit(list, ticketOf(list, ticket.id), visit) }), () => {
      this.answer(out ? 'goodbye' : 'welcome', ticketOf(this.state.list, ticket.id), visit.visit);
      this.tick();
    });
  };

  /** Not on this list: somebody may have registered a minute ago. */
  ask(shown) {
    sendForJson('POST', `${this.url}/entries`, { ticket: shown, part: this.part.id, visit: visitId(), out: this.isOut }).then(({ admission, ticket }) => {
      if (!this.gone) {
        this.setState(({ list }) => ({ list: withTicket(list, ticket), trouble: null }), () => this.answer(admission, ticket));
      }
    }, () => !this.gone && this.answer('no_connection', null));
  }

  change = (method, ticket, path) => {
    this.setState({ busy: true });
    // What it let in itself goes first, or there is nothing to take back yet.
    this.sync.tell().then(() => sendForJson(method, `${this.url}/${ticket.id}/${path}`)).then((fresh) => !this.gone && this.setState(({ list, answer }) => ({ busy: false, list: withTicket(list, fresh), answer: answer?.ticket?.id === fresh.id ? null : answer })), (error) => {
      snackbarStore.add({ type: 'error', text: error.message || t('needs_connection') }, 6000);
      if (!this.gone) {
        this.setState({ busy: false });
      }
    });
  };

  takeBack = (ticket) => this.change('DELETE', ticket, `entry/${this.part.id}`);

  block = (ticket) => this.change(ticket.state === 'blocked' ? 'DELETE' : 'PUT', ticket, 'block');

  choose = (chosen) => {
    doorPart.keep(window.localStorage, this.id, chosen);
    this.setState({ chosen, answer: null });
  };

  turn = (way) => {
    doorWay.keep(window.localStorage, this.id, way);
    this.setState({ way, answer: null });
  };

  sold = (tickets, letsIn) => {
    this.setState(({ list }) => ({ list: tickets.reduce(withTicket, list) }), () => letsIn && tickets.forEach((ticket) => judged(this.state.list, this.part, ticket, new Date()) === 'welcome' && this.pass(ticket, false, false)));
  };

  back = () => this.props.router.navigate(LIST_VIEW);

  renderHead(now) {
    const { list } = this.state;
    const sum = counts(list, this.part, now);

    return h('header', { className: styles.head },
      h('h2', { className: styles.title }, list.title),
      h('p', { className: styles.counter }, t(isOnce(list, this.part) && this.part.leaving === 'free' ? 'counter' : 'counter_today', { in: sum.in, all: sum.all })),
      this.part.leaving !== 'free' && h('p', { className: styles.counter }, translate(NOW[this.part.leaving], { count: sum.now })),
      this.sync.after !== null && h('p', { className: styles.sub, role: 'status' }, t('loading', { count: list.tickets.length })));
  }

  renderWay() {
    const { leaving } = this.part;

    return h(PillChoices, { name: 'hive-door-way', legend: t('way'), value: this.isOut ? 'out' : 'in', onChange: this.turn, choices: Object.entries(WAYS[leaving]).map(([value, label]) => ({ value, label: translate(label) })) });
  }

  renderScanner() {
    const { answer } = this.state;
    const ticket = answer?.ticket ?? null;

    return h(DoorScanner, {
      answer,
      isOut: this.isOut,
      finishes: this.part.leaving === 'finish',
      onScan: this.scan,
      onUndo: ticket && (() => this.takeBack(ticket)),
      onMore: ticket && answer.admission === 'welcome' && answer.left > 0 ? () => this.pass(ticket) : null,
      onAnyway: ticket && mayBeOverruled(answer.admission) ? () => this.pass(ticket, true) : null,
    });
  }

  render() {
    const { list, error, trouble, busy, selling, moving } = this.state;
    if (error !== null) {
      return h(Page, null, h(Note, { tone: 'attention' }, error));
    }
    if (list === null) {
      return h(Loader);
    }
    const now = new Date();
    const { letsIn, sells, blocks } = this.options;

    return h(Page, null, h('div', { className: styles.door },
      this.renderHead(now),
      list.parts.length > 1 && h(PillChoices, { name: 'hive-door-part', legend: t('checks'), value: this.part.id, onChange: this.choose, choices: list.parts.map((part) => ({ value: part.id, label: part.name })) }),
      this.part.leaving !== 'free' && this.renderWay(),
      trouble !== null && h(Note, { tone: 'attention' }, translate(TROUBLE[trouble], { count: this.sync.queue.waiting().length })),
      Math.abs(this.sync.minutesOff) > MOST_OFF && h(Note, { tone: 'attention' }, t('wrong_clock', { minutes: Math.abs(this.sync.minutesOff) })),
      letsIn && this.renderScanner(),
      sells && h('p', { className: styles.presses }, h(Button, { icon: 'banknote', onClick: () => this.setState({ selling: true }) }, t('sell'))),
      h(DoorPeople, { list, part: this.part, now, isOut: this.isOut, busy, onLetIn: letsIn ? (ticket) => this.scan(ticket.id) : null, onTakeBack: letsIn ? this.takeBack : null, onBlock: blocks ? this.block : null, onMove: letsIn ? (ticket) => this.setState({ moving: ticket }) : null }),
      h('p', { className: styles.presses },
        h(Button, { icon: 'download', small: true, href: `${this.url}/export`, download: true }, t('download')),
        sells && h(Button, { icon: 'download', small: true, href: `${this.url}/sales/export`, download: true }, translate('yiggle_hive.tickets.sales.download'))),
      moving !== null && h(DoorTime, { url: this.url, ticket: moving, onMoved: (tickets) => this.sold(tickets, false), onClose: () => this.setState({ moving: null }) }),
      selling && h(DoorSale, { url: this.url, letsIn, opens: (kind) => opensPart(list, this.part, kind), onSold: this.sold, onClose: () => this.setState({ selling: false }) })));
  }
}

export default withHelp(DoorView, function () {
  return { backButton: { onClick: this.back } };
});
