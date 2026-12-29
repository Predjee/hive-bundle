import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import { getJson, sendForJson } from '../shared/request';
import { Button, Card, Note, Page, TextInput, VisuallyHidden } from '../shared/ui';
import DoorAnswer from './DoorAnswer';
import DoorCamera from './DoorCamera';
import DoorPeople from './DoorPeople';
import { counts, judged, lastVisit, merged, ticketOf, visitNow, withTicket, withVisit } from './doorModel';
import { doorQueue } from './doorQueue';
import { allowSound, signal } from './doorSignals';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.door.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';

const EVERY = 5000;

/** One door. It answers from its own list and tells the server after, so a bad connection does not stop the queue. */
class DoorView extends React.Component {
  state = { list: null, error: null, offline: false, answer: null, camera: false, code: '', busy: false };

  componentDidMount() {
    this.queue = doorQueue(window.localStorage, this.props.router.attributes.id);
    getJson(this.url).then((list) => !this.gone && this.setState({ list: this.queue.waiting().reduce(this.remembered, list) }, this.tick), this.fail);
    document.addEventListener('visibilitychange', this.stayAwake);
  }

  componentWillUnmount() {
    this.gone = true;
    window.clearTimeout(this.timer);
    document.removeEventListener('visibilitychange', this.stayAwake);
    this.awake?.release?.();
  }

  get url() {
    return `/admin/api/hive/tickets/${encodeURIComponent(this.props.router.attributes.id)}`;
  }

  get options() {
    return this.props.router.route.options;
  }

  fail = (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') });

  /** Let in before a reload, and not sent yet. */
  remembered = (list, visit) => {
    const ticket = ticketOf(list, visit.ticket);

    return ticket === null || visitNow(list, ticket, new Date(visit.at)) !== null ? list : withVisit(list, ticket, new Date(visit.at));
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
    if (this.state.answer?.ticket?.id === visit.ticket) {
      this.answer(admission, ticket);
    } else {
      snackbarStore.add({ type: 'warning', text: t('contradicted', { name: ticket?.name ?? ticket?.reference ?? '' }) }, 15000);
    }
  }

  answer(admission, ticket) {
    signal(admission === 'welcome');
    const { list } = this.state;
    const visit = ticket && admission === 'already_in' ? visitNow(list, ticket, new Date()) ?? lastVisit(ticket) : null;
    this.setState({ answer: { key: Date.now(), admission, ticket, visit } });
  }

  scan = (shown) => {
    const { list } = this.state;
    const at = new Date();
    const ticket = ticketOf(list, shown);
    if (ticket === null) {
      this.ask(shown);

      return;
    }
    const admission = judged(list, ticket, at);
    this.answer(admission, ticket);
    if (admission === 'welcome') {
      this.queue.add({ ticket: ticket.id, at: at.toISOString() });
      this.setState({ list: withVisit(list, ticket, at) }, this.tick);
    }
  };

  /** Not on this list: somebody may have registered a minute ago. */
  ask(shown) {
    sendForJson('POST', `${this.url}/entries`, { ticket: shown }).then(({ admission, ticket }) => {
      if (!this.gone) {
        this.setState(({ list }) => ({ list: withTicket(list, ticket), offline: false }), () => this.answer(admission, ticket));
      }
    }, () => !this.gone && this.answer('no_connection', null));
  }

  submit = (event) => {
    event.preventDefault();
    allowSound();
    if (this.state.code.trim() !== '') {
      this.scan(this.state.code);
      this.setState({ code: '' });
    }
  };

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

  takeBack = (ticket) => this.change('DELETE', ticket, 'entry');

  block = (ticket) => this.change(ticket.state === 'blocked' ? 'DELETE' : 'PUT', ticket, 'block');

  toggleCamera = () => {
    allowSound();
    this.setState(({ camera }) => ({ camera: !camera }), this.stayAwake);
  };

  /** A phone that scans does not go to sleep. */
  stayAwake = () => {
    if (this.state.camera && !document.hidden) {
      navigator.wakeLock?.request('screen').then((lock) => {
        this.awake = lock;
      }, () => {});
    } else {
      this.awake?.release?.();
    }
  };

  back = () => this.props.router.navigate(LIST_VIEW);

  renderScanning() {
    const { camera, answer, code } = this.state;

    return h(Card, { as: 'section' },
      camera && h(DoorCamera, { onScan: this.scan }),
      h(DoorAnswer, { answer, onUndo: answer?.ticket ? () => this.takeBack(answer.ticket) : null }),
      h('div', { className: styles.ways },
        h(Button, { variant: camera ? 'secondary' : 'primary', icon: 'camera', onClick: this.toggleCamera }, camera ? t('camera_off') : t('camera_on')),
        h('form', { className: styles.typed, onSubmit: this.submit },
          h(VisuallyHidden, { as: 'label', htmlFor: 'hive-door-code' }, t('code')),
          h(TextInput, { id: 'hive-door-code', value: code, autoComplete: 'off', autoCapitalize: 'characters', placeholder: t('code'), onChange: (event) => this.setState({ code: event.target.value }) }),
          h(Button, { type: 'submit' }, t('check')))));
  }

  render() {
    const { list, error, offline, busy } = this.state;
    if (error !== null) {
      return h(Page, null, h(Note, { tone: 'attention' }, error));
    }
    if (list === null) {
      return h(Loader);
    }
    const now = new Date();
    const sum = counts(list, now);
    const waiting = this.queue.waiting().length;

    return h(Page, null, h('div', { className: styles.door },
      h('header', { className: styles.head },
        h('h2', { className: styles.title }, list.title),
        h('p', { className: styles.counter }, list.rule === 'once' ? t('counter', { in: sum.in, all: sum.all }) : t('counter_today', { in: sum.in, all: sum.all }))),
      offline && h(Note, { tone: 'attention' }, t('offline', { count: waiting })),
      this.options.letsIn && this.renderScanning(),
      h(DoorPeople, { list, now, busy, onLetIn: this.options.letsIn ? (ticket) => this.scan(ticket.id) : null, onTakeBack: this.options.letsIn ? this.takeBack : null, onBlock: this.options.blocks ? this.block : null }),
      h('p', null, h(Button, { icon: 'download', small: true, href: `${this.url}/export`, download: true }, t('download')))));
  }
}

export default withHelp(DoorView, function () {
  return { backButton: { onClick: this.back } };
});
