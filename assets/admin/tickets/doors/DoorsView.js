import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { dateText, momentOfToday } from '../../shared/moments';
import { getJson, sendForJson } from '../../shared/request';
import { Badge, Button, Card, Dialog, EmptyState, ListFrame, Note } from '../../shared/ui';
import EventTabs from '../EventTabs';
import styles from '../Tickets.scss';
import DoorCode from './DoorCode';
import DoorForm from './DoorForm';
import DoorMachines from './DoorMachines';
import { isScanning, newDoor } from './doorsModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.doors.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';

const EVERY = 10000;

/** Where people come in, and the phones that scan there. */
class DoorsView extends React.Component {
  state = { view: null, error: null, changing: null, showing: null, removing: null, opening: null };

  componentDidMount() {
    this.load();
    // Somebody is watching for the phone they are connecting.
    this.timer = window.setInterval(() => !document.hidden && this.state.changing === null && this.load(), EVERY);
  }

  componentWillUnmount() {
    this.gone = true;
    window.clearInterval(this.timer);
  }

  get url() {
    return `/admin/api/hive/tickets/${encodeURIComponent(this.props.router.attributes.id)}`;
  }

  get options() {
    return this.props.router.route.options;
  }

  fail = (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') });

  show = (view) => {
    if (!this.gone) {
      this.setState({ view, error: null });
    }

    return view;
  };

  load = () => getJson(`${this.url}/doors`).then(this.show, this.fail);

  ask = (method, path, body) => sendForJson(method, `${this.url}/doors${path}`, body).then(this.show);

  start = () => this.setState(({ view }) => ({ changing: newDoor(view, t('new_name')) }));

  /** A new one shows its code at once: that is what it was made for. */
  save = (id, door) => this.ask(id === null ? 'POST' : 'PUT', id === null ? '' : `/${id}`, door).then(({ doors }) => this.setState({ changing: null, showing: id === null ? doors[doors.length - 1].id : null }));

  remove = () => this.ask('DELETE', `/${this.state.removing.id}`).then(() => this.setState({ removing: null }), (error) => {
    this.setState({ removing: null });
    this.fail(error);
  });

  renderPhone = (door, phone) => h('li', { key: phone.id, className: styles.person },
    h('span', { className: styles.what },
      h('strong', null, phone.name),
      h('span', { className: styles.sub }, isScanning(phone) ? t('seen_now') : t('seen', { moment: momentOfToday(phone.seenAt, interfaceLocale()) }))),
    h(Button, { small: true, onClick: () => this.ask('DELETE', `/${door.id}/phones/${phone.id}`).catch(this.fail) }, t('disconnect')));

  renderDoor = (door) => {
    const part = this.state.view.parts.find((one) => one.id === door.part);
    const opens = this.state.view.machines.filter((machine) => door.machines.includes(machine.id)).map((machine) => machine.name);
    const facts = [part?.name, `${t('until')} ${dateText(door.until, interfaceLocale())}`, door.sells && t('sells'), door.blocks && t('blocks'), opens.length > 0 && translate('yiggle_hive.tickets.machines.at', { names: opens.join(', ') })];

    return h(Card, { key: door.id, as: 'section' },
      h('div', { className: styles.person },
        h('span', { className: styles.what },
          h('strong', { className: styles.name }, door.name),
          h('span', { className: styles.sub }, facts.filter(Boolean).join(' · ')),
          door.over && h('span', { className: styles.badges }, h(Badge, { tone: 'neutral' }, t('over')))),
        h('span', { className: styles.presses },
          !door.over && h(Button, { variant: 'primary', onClick: () => this.setState({ showing: door.id }) }, t('code')),
          !door.over && h(Button, { onClick: () => this.setState({ opening: door.id }) }, translate('yiggle_hive.tickets.machines.title')),
          h(Button, { onClick: () => this.setState({ changing: door }) }, t('change')),
          h(Button, { variant: 'ghost', onClick: () => this.setState({ removing: door }) }, t('remove')))),
      h('p', { className: styles.sub }, t('phones', { count: door.phones.length })),
      door.phones.length > 0 && h('ul', { className: styles.list }, door.phones.map((phone) => this.renderPhone(door, phone))));
  };

  renderDialogs() {
    const { view, changing, showing, removing, opening } = this.state;
    const opened = view.doors.find((door) => door.id === opening);
    const shown = view.doors.find((door) => door.id === showing);

    return h(React.Fragment, null,
      changing !== null && h(DoorForm, { door: changing, parts: view.parts, openers: view.openers, maySell: view.maySell, mayBlock: view.mayBlock, onSave: this.save, onClose: () => this.setState({ changing: null }) }),
      shown !== undefined && h(DoorCode, { door: shown, onRenew: () => this.ask('POST', `/${shown.id}/link`), onClose: () => this.setState({ showing: null }) }),
      opened !== undefined && h(DoorMachines, { door: opened, machines: view.machines, accessUrl: view.accessUrl, onChanged: this.load, onClose: () => this.setState({ opening: null }) }),
      removing !== null && h(Dialog, { open: true, title: t('remove_title', { name: removing.name }), cancelText: t('cancel'), confirmText: t('remove'), onCancel: () => this.setState({ removing: null }), onConfirm: this.remove }, t('remove_text', { count: removing.phones.length })));
  }

  render() {
    const { view, error } = this.state;
    if (view === null) {
      return error === null ? h(Loader) : h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }

    return h(ListFrame, null, h('div', { className: styles.stack },
      h('h2', { className: styles.title }, view.title),
      this.options.setsUp && h(EventTabs, { router: this.props.router }),
      error !== null && h(Note, { tone: 'attention' }, error),
      view.doors.length === 0
        ? h(EmptyState, { title: t('nothing'), text: t('nothing_text'), action: h(Button, { variant: 'primary', onClick: this.start }, t('make')) })
        : h('p', { className: styles.text }, t('intro')),
      view.doors.map(this.renderDoor),
      h('p', { className: styles.presses },
        view.doors.length > 0 && h(Button, { icon: 'plus', onClick: this.start }, t('add')),
        h(Button, { icon: 'download', small: true, href: `${this.url}/export`, download: true }, t('download')),
        this.options.sells && h(Button, { icon: 'download', small: true, href: `${this.url}/sales/export`, download: true }, t('download_sales')))),
    this.renderDialogs());
  }
}

export default withHelp(DoorsView, function () {
  return { backButton: { onClick: () => this.props.router.navigate(LIST_VIEW) } };
});
