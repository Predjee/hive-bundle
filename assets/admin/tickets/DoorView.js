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
import { counts, detailsOf, isOnce, judged, mayBeOverruled, merged, opensPart, partToCheck, ticketOf, withTicket, withVisit } from './doorModel';
import { doorPart, doorQueue } from './doorQueue';
import { signal } from './doorSignals';
import { visitId } from './visitId';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.door.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';

const EVERY = 5000;

const NOTHING = { moment: null, parts: [], left: null };

/** One door. It answers from its own list and tells the server after, so a bad connection does not stop the queue. */
class DoorView extends React.Component {
  state = { list: null, chosen: doorPart.of(window.localStorage, this.props.router.attributes.id), error: null, offline: false, answer: null, busy: false, selling: false };

  componentDidMount() {
    this.queue = doorQueue(window.localStorage, this.id);
    getJson(this.url).then((list) => !this.gone && this.setState({ list: this.queue.waiting().reduce(this.remembered, list) }, this.tick), this.fail);
  }

  componentWillUnmount() {
    this.gone = true;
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

  /** Let in before a reload, and not sent yet. */
  remembered = (list, visit) => {
    const ticket = ticketOf(list, visit.ticket);

    return ticket === null ? list : withVisit(list, ticket, visit);
  };

  tick = () => {
    window.clearTimeout(this.timer);
    this.send()
      .then(() => (document.hidden ? null : getJson(`${this.url}?since=${encodeURIComponent(this.state.list.now)}`)))
      .then((news) => !this.gone && this.setState(({ list }) => ({ offline: false, list: news === null ? list : merged(list, news, this.queue.waiting()) })), () => !this.gone && this.setState({ offline: true }))
      .then(() => {
        if (!this.gone) {
          this.timer = window.setTimeout(this.tick, EVERY);
        }
      });
  };

  /** One after the other and the oldest first, as they came. What fails stays for the next time. */
  send() {
    this.sending ??= this.sendAll().finally(() => {
      this.sending = null;
    });

    return this.sending;
  }

  async sendAll() {
    for (let [visit] = this.queue.waiting(); visit; [visit] = this.queue.waiting()) {
      const { admission, ticket } = await sendForJson('POST', `${this.url}/entries`, visit);
      this.queue.done(visit);
      if (this.gone) {
        return;
      }
      this.setState(({ list }) => ({ list: withTicket(list, ticket) }));
      if (admission !== 'welcome') {
        this.contradicted(admission, ticket, visit);
      }
    }
  }

  /** Another door was first, or the ticket was cancelled a moment ago. */
  contradicted(admission, ticket, visit) {
    if (this.state.answer?.visit === visit.visit) {
      this.answer(admission, ticket);
    } else {
      snackbarStore.add({ type: 'warning', text: t('contradicted', { name: ticket?.name ?? ticket?.reference ?? ticket?.label ?? '' }) }, 15000);
    }
  }

  answer(admission, ticket, visit = null) {
    signal(admission === 'welcome');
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
    const admission = judged(list, this.part, ticket, new Date());
    admission === 'welcome' ? this.letIn(ticket) : this.answer(admission, ticket);
  };

  letIn = (ticket, anyway = false) => {
    const visit = { visit: visitId(), ticket: ticket.id, part: this.part.id, at: new Date().toISOString(), anyway };
    this.queue.add(visit);
    this.setState(({ list }) => ({ list: withVisit(list, ticketOf(list, ticket.id), visit) }), () => {
      this.answer('welcome', ticketOf(this.state.list, ticket.id), visit.visit);
      this.tick();
    });
  };

  /** Not on this list: somebody may have registered a minute ago. */
  ask(shown) {
    sendForJson('POST', `${this.url}/entries`, { ticket: shown, part: this.part.id, visit: visitId() }).then(({ admission, ticket }) => {
      if (!this.gone) {
        this.setState(({ list }) => ({ list: withTicket(list, ticket), offline: false }), () => this.answer(admission, ticket));
      }
    }, () => !this.gone && this.answer('no_connection', null));
  }

  change = (method, ticket, path) => {
    this.setState({ busy: true });
    // What it let in itself goes first, or there is nothing to take back yet.
    this.send().then(() => sendForJson(method, `${this.url}/${ticket.id}/${path}`)).then((fresh) => !this.gone && this.setState(({ list, answer }) => ({ busy: false, list: withTicket(list, fresh), answer: answer?.ticket?.id === fresh.id ? null : answer })), (error) => {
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

  sold = (tickets, letsIn) => {
    this.setState(({ list }) => ({ list: tickets.reduce(withTicket, list) }), () => letsIn && tickets.forEach((ticket) => judged(this.state.list, this.part, ticket, new Date()) === 'welcome' && this.letIn(ticket)));
  };

  back = () => this.props.router.navigate(LIST_VIEW);

  renderHead(now) {
    const { list } = this.state;
    const sum = counts(list, this.part, now);

    return h('header', { className: styles.head },
      h('h2', { className: styles.title }, list.title),
      h('p', { className: styles.counter }, t(isOnce(list, this.part) ? 'counter' : 'counter_today', { in: sum.in, all: sum.all })));
  }

  renderScanner() {
    const { answer } = this.state;
    const ticket = answer?.ticket ?? null;

    return h(DoorScanner, {
      answer,
      onScan: this.scan,
      onUndo: ticket && (() => this.takeBack(ticket)),
      onMore: ticket && answer.admission === 'welcome' && answer.left > 0 ? () => this.letIn(ticket) : null,
      onAnyway: ticket && mayBeOverruled(answer.admission) ? () => this.letIn(ticket, true) : null,
    });
  }

  render() {
    const { list, error, offline, busy, selling } = this.state;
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
      offline && h(Note, { tone: 'attention' }, t('offline', { count: this.queue.waiting().length })),
      letsIn && this.renderScanner(),
      sells && h('p', { className: styles.presses }, h(Button, { icon: 'banknote', onClick: () => this.setState({ selling: true }) }, t('sell'))),
      h(DoorPeople, { list, part: this.part, now, busy, onLetIn: letsIn ? (ticket) => this.scan(ticket.id) : null, onTakeBack: letsIn ? this.takeBack : null, onBlock: blocks ? this.block : null }),
      h('p', { className: styles.presses },
        h(Button, { icon: 'download', small: true, href: `${this.url}/export`, download: true }, t('download')),
        sells && h(Button, { icon: 'download', small: true, href: `${this.url}/sales/export`, download: true }, translate('yiggle_hive.tickets.sales.download'))),
      selling && h(DoorSale, { url: this.url, letsIn, opens: (kind) => opensPart(list, this.part, kind), onSold: this.sold, onClose: () => this.setState({ selling: false }) })));
  }
}

export default withHelp(DoorView, function () {
  return { backButton: { onClick: this.back } };
});
