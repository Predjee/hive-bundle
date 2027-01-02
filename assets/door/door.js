import { Answer, isGood } from './answer.js';
import { detailsOf, judged, judgedOut, mayBeOverruled, opensPart, partToCheck, ticketOf, timeToMove, withTicket, withVisit } from './model.js';
import { OtherTime } from './other-time.js';
import { t } from './page.js';
import { Panel } from './panel.js';
import { People } from './people.js';
import { Component, h } from './vendor/preact.js';
import { doorPart, doorQueue, doorWay } from './queue.js';
import { get, send } from './request.js';
import { Sale } from './sale.js';
import { Scanner } from './scanner.js';
import { signal } from './signals.js';
import { keeper } from './store.js';
import { DoorSync } from './sync.js';
import { Top } from './top.js';
import { visitId } from './visit-id.js';

const EVERY = 5000;

const LONG_ENOUGH = 8000;

const NOTHING = { moment: null, parts: [], left: null, also: [] };

/** One door. It answers from its own list and tells the server after, so a bad connection does not stop the queue. */
export class Door extends Component {
  state = { list: null, chosen: doorPart.of(window.localStorage, this.props.id), way: doorWay.of(window.localStorage, this.props.id), offline: false, said: null, answer: null, seen: false, busy: false, sheet: null, moving: null };

  componentDidMount() {
    this.keeper = keeper(this.props.id);
    this.sync = new DoorSync({
      url: this.props.url, get, send, queue: doorQueue(window.localStorage, this.props.id),
      change: (next) => this.setState(({ list }) => ({ list: next(list) }), () => this.keeper.see(this.sync.state(this.state.list))),
      contradicted: this.contradicted,
      gateClosed: () => !this.gone && this.say(t('door.gate_closed')),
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
    signal(isGood({ admission }));
    const details = ticket === null ? NOTHING : detailsOf(this.state.list, this.part, ticket, admission, new Date());
    this.setState({ seen: false, answer: { key: Date.now(), admission, ticket, visit, ...details } });
  }

  /** Not while somebody looks for a name or sells: a ticket on the table is not at the door then. */
  show = (shown) => this.state.sheet === null && this.state.moving === null && this.scan(shown);

  scan = (shown) => {
    const { list } = this.state;
    const ticket = ticketOf(list, shown);
    if (ticket === null) {
      this.ask(shown);

      return;
    }
    const admission = (this.isOut ? judgedOut : judged)(list, this.part, ticket, new Date());
    isGood({ admission }) ? this.pass(ticket) : this.answer(admission, ticket);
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

  close = () => this.setState({ sheet: null, moving: null });

  /** From the list: the answer says it, as it does for a scan. */
  letIn = (ticket) => {
    this.close();
    this.scan(ticket.id);
  };

  move = (ticket) => this.setState({ sheet: null, moving: { ticket, part: this.part, slot: timeToMove(this.part, ticket) }, seen: true });

  renderAnswer() {
    const { answer, seen } = this.state;
    const ticket = answer?.ticket ?? null;

    return h(Answer, {
      answer: seen ? null : answer,
      isOut: this.isOut,
      finishes: this.part.leaving === 'finish',
      onNext: () => this.setState({ seen: true }),
      onUndo: ticket && (() => this.takeBack(ticket)),
      onMore: ticket && answer.admission === 'welcome' && answer.left > 0 ? () => this.pass(ticket) : null,
      onAnyway: ticket && mayBeOverruled(answer.admission) ? () => this.pass(ticket, true) : null,
      onTime: ticket && ['too_early', 'too_late'].includes(answer.admission) && timeToMove(this.part, ticket) !== null ? () => this.move(ticket) : null,
    });
  }

  renderSheet(now) {
    const { url } = this.props;
    const { list, busy, sheet, moving } = this.state;
    if (moving !== null) {
      return h(OtherTime, { url, ...moving, onMoved: (tickets) => this.sold(tickets, false), onClose: this.close });
    }
    if (sheet === 'sale') {
      return h(Sale, { url, opens: (kind) => opensPart(list, this.part, kind), onSold: this.sold, onClose: this.close });
    }

    return sheet === 'people' && h(People, { list, part: this.part, now, isOut: this.isOut, busy, onLetIn: this.letIn, onTakeBack: this.takeBack, onBlock: list.door.blocks ? this.block : null, onMove: this.move, onStop: this.leave, onClose: this.close });
  }

  render(props, state) {
    const { list, answer } = state;
    if (list === null) {
      return h('p', { class: 'sub loading', role: 'status' }, t('phone.loading'));
    }
    const now = new Date();

    return h('div', { class: 'door' },
      h(Top, { list, part: this.part, now, isLoading: this.sync.after !== null }),
      h(Scanner, { id: props.id, onScan: this.show }, (scanner) => h(Panel, {
        list, part: this.part, isOut: this.isOut, state, sync: this.sync, scanner,
        onPart: this.choose, onWay: this.turn, onUndo: () => this.takeBack(answer.ticket),
        onFind: () => this.setState({ sheet: 'people' }), onSell: () => this.setState({ sheet: 'sale' }),
      })),
      this.renderAnswer(),
      this.renderSheet(now));
  }
}
