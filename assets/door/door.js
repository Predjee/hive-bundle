import { counts, isOnce } from './counts.js';
import { detailsOf, judged, judgedOut, mayBeOverruled, opensPart, partToCheck, ticketOf, withTicket, withVisit } from './model.js';
import { OtherTime } from './other-time.js';
import { t } from './page.js';
import { People } from './people.js';
import { Component, h } from './vendor/preact.js';
import { doorPart, doorQueue, doorWay } from './queue.js';
import { get, send } from './request.js';
import { Sale } from './sale.js';
import { Scanner } from './scanner.js';
import { signal } from './signals.js';
import { keeper } from './store.js';
import { DoorSync } from './sync.js';
import { Button, Choices, Note } from './ui.js';
import { visitId } from './visit-id.js';

const EVERY = 5000;

const GOOD = ['welcome', 'goodbye'];

const NOW = { return: 'door.now_inside', finish: 'door.now_on_the_way' };

const WAYS = { return: { in: 'door.way_in', out: 'door.way_out' }, finish: { in: 'door.way_start', out: 'door.way_finish' } };

/** Minutes. */
const MOST_OFF = 2;

const LONG_ENOUGH = 8000;

const NOTHING = { moment: null, parts: [], left: null };

/** One door. It answers from its own list and tells the server after, so a bad connection does not stop the queue. */
export class Door extends Component {
  state = { list: null, chosen: doorPart.of(window.localStorage, this.props.id), way: doorWay.of(window.localStorage, this.props.id), offline: false, said: null, answer: null, busy: false, selling: false, moving: null };

  componentDidMount() {
    this.keeper = keeper(this.props.id);
    this.sync = new DoorSync({
      url: this.props.url, get, send, queue: doorQueue(window.localStorage, this.props.id),
      change: (next) => this.setState(({ list }) => ({ list: next(list) }), () => this.keeper.see(this.sync.state(this.state.list))),
      contradicted: this.contradicted,
    });
    document.addEventListener('visibilitychange', this.keepNow);
    this.sync.open(this.props.kept).then(this.tick, this.props.onRefused);
  }

  componentWillUnmount() {
    this.gone = true;
    this.sync.stop();
    this.keeper.stop();
    window.clearTimeout(this.timer);
    document.removeEventListener('visibilitychange', this.keepNow);
  }

  keepNow = () => document.hidden && this.keeper.store();

  get part() {
    return partToCheck(this.state.list, this.state.chosen, new Date());
  }

  /** Whether this phone scans who goes. */
  get isOut() {
    return this.part.leaving !== 'free' && this.state.way === 'out';
  }

  tick = () => {
    window.clearTimeout(this.timer);
    this.sync.round().then(() => false, (error) => {
      if (error.status === 401) {
        this.props.onRefused(error);
      }

      return true;
    }).then((offline) => {
      if (!this.gone) {
        this.setState({ offline });
        this.timer = window.setTimeout(this.tick, EVERY);
      }
    });
  };

  say(said) {
    this.setState({ said });
    window.setTimeout(() => !this.gone && this.setState((now) => (now.said === said ? { said: null } : null)), LONG_ENOUGH);
  }

  /** Another door was first, or the ticket was cancelled a moment ago. */
  contradicted = (admission, ticket, visit) => {
    if (this.gone) {
      return;
    }
    if (this.state.answer?.visit === visit.visit) {
      this.answer(admission, ticket);
    } else {
      this.say(t('door.contradicted', { name: ticket?.name ?? ticket?.reference ?? ticket?.label ?? '' }));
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
      this.keeper.see(this.sync.state(this.state.list));
      this.answer(out ? 'goodbye' : 'welcome', ticketOf(this.state.list, ticket.id), visit.visit);
      this.tick();
    });
  };

  /** Not on this list: somebody may have registered a minute ago. */
  ask(shown) {
    send('POST', `${this.props.url}/entries`, { ticket: shown, part: this.part.id, visit: visitId(), out: this.isOut }).then(({ admission, ticket }) => {
      if (!this.gone) {
        this.setState(({ list }) => ({ list: withTicket(list, ticket), offline: false }), () => this.answer(admission, ticket));
      }
    }, () => !this.gone && this.answer('no_connection', null));
  }

  change = (method, ticket, path) => {
    this.setState({ busy: true });
    // What it let in itself goes first, or there is nothing to take back yet.
    this.sync.tell().then(() => send(method, `${this.props.url}/${ticket.id}/${path}`)).then((fresh) => !this.gone && this.setState(({ list, answer }) => ({ busy: false, list: withTicket(list, fresh), answer: answer?.ticket?.id === fresh.id ? null : answer })), (error) => {
      if (!this.gone) {
        this.setState({ busy: false });
        this.say(error.status !== undefined && error.message ? error.message : t('door.needs_connection'));
      }
    });
  };

  takeBack = (ticket) => this.change('DELETE', ticket, `entry/${this.part.id}`);

  block = (ticket) => this.change(ticket.state === 'blocked' ? 'DELETE' : 'PUT', ticket, 'block');

  choose = (chosen) => {
    doorPart.keep(window.localStorage, this.props.id, chosen);
    this.setState({ chosen, answer: null });
  };

  turn = (way) => {
    doorWay.keep(window.localStorage, this.props.id, way);
    this.setState({ way, answer: null });
  };

  sold = (tickets, letsIn) => {
    this.setState(({ list }) => ({ list: tickets.reduce(withTicket, list) }), () => letsIn && tickets.forEach((ticket) => judged(this.state.list, this.part, ticket, new Date()) === 'welcome' && this.pass(ticket, false, false)));
  };

  leave = () => window.confirm(t('phone.stop_sure')) && this.sync.tell().then(() => send('DELETE', `${this.props.url}/phone`)).then(this.props.onLeft, () => this.say(t('door.needs_connection')));

  renderHead(now) {
    const { list } = this.state;
    const sum = counts(list, this.part, now);

    return h('header', null,
      h('h1', null, list.title),
      h('p', { class: 'sub' }, list.door.name),
      h('p', { class: 'counter' }, t(isOnce(list, this.part) && this.part.leaving === 'free' ? 'door.counter' : 'door.counter_today', { in: sum.in, all: sum.all })),
      this.part.leaving !== 'free' && h('p', { class: 'counter' }, t(NOW[this.part.leaving], { count: sum.now })),
      this.sync.after !== null && h('p', { class: 'sub', role: 'status' }, t('door.loading', { count: list.tickets.length })));
  }

  renderNotes() {
    const { offline, said } = this.state;
    const { minutesOff, queue } = this.sync;

    return [
      offline && h(Note, { key: 'offline' }, t('door.offline', { count: queue.waiting().length })),
      said !== null && h(Note, { key: 'said' }, said),
      Math.abs(minutesOff) > MOST_OFF && h(Note, { key: 'clock' }, t('door.wrong_clock', { minutes: Math.abs(minutesOff) })),
    ];
  }

  renderScanner() {
    const { answer } = this.state;
    const ticket = answer?.ticket ?? null;

    return h(Scanner, {
      answer,
      isOut: this.isOut,
      finishes: this.part.leaving === 'finish',
      onScan: this.scan,
      onUndo: ticket && (() => this.takeBack(ticket)),
      onMore: ticket && answer.admission === 'welcome' && answer.left > 0 ? () => this.pass(ticket) : null,
      onAnyway: ticket && mayBeOverruled(answer.admission) ? () => this.pass(ticket, true) : null,
    });
  }

  render({ url }, { list, busy, selling, moving }) {
    if (list === null) {
      return h('p', { class: 'sub loading', role: 'status' }, t('phone.loading'));
    }
    const now = new Date();
    const ways = Object.entries(WAYS[this.part.leaving] ?? {});

    return [
      this.renderHead(now),
      list.parts.length > 1 && h(Choices, { name: 'door-part', legend: t('door.checks'), value: this.part.id, onChange: this.choose, choices: list.parts.map((part) => ({ value: part.id, label: part.name })) }),
      ways.length > 0 && h(Choices, { name: 'door-way', legend: t('door.way'), value: this.isOut ? 'out' : 'in', onChange: this.turn, choices: ways.map(([value, label]) => ({ value, label: t(label) })) }),
      this.renderNotes(),
      this.renderScanner(),
      list.door.sells && h(Button, { tone: 'wide', onClick: () => this.setState({ selling: true }) }, t('door.sell')),
      h(People, { list, part: this.part, now, isOut: this.isOut, busy, onLetIn: (ticket) => this.scan(ticket.id), onTakeBack: this.takeBack, onBlock: list.door.blocks ? this.block : null, onMove: (ticket) => this.setState({ moving: ticket }) }),
      h('footer', null, h(Button, { small: true, onClick: this.leave }, t('phone.stop'))),
      moving !== null && h(OtherTime, { url, ticket: moving, onMoved: (tickets) => this.sold(tickets, false), onClose: () => this.setState({ moving: null }) }),
      selling && h(Sale, { url, opens: (kind) => opensPart(list, this.part, kind), onSold: this.sold, onClose: () => this.setState({ selling: false }) }),
    ];
  }
}
