import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { Loader } from 'sulu-admin-bundle/components';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { getJson, sendJson, sendForJson } from '../../shared/request';
import { Card, ConsequenceDialog, FieldLabel, Hint, ListFrame, Note, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { copyOf, started, usesTimes, withExtra, withNewKind, withNewPart, withKind, withPart, withoutKind, withoutPart } from './eventModel';
import EventTabs from '../EventTabs';
import EventStart from './EventStart';
import KindsCard from './KindsCard';
import OfferCard from './OfferCard';
import PartsCard from './PartsCard';
import TimesOffer from './TimesOffer';
import { minutesOff, timeOf } from './timesModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const URL = '/admin/api/hive/ticket-events';
const LIST_VIEW = 'yiggle_hive.tickets';
const EVENT_VIEW = 'yiggle_hive.tickets.event';
const FORM_VIEW = 'yiggle_hive.form_edit';

// What a copy starts with, on its way to the screen of a new event.
let copied = null;

/** One event: what is checked at the door, which tickets there are and what each opens, and the times people can choose. */
class EventView extends React.Component {
  state = { event: null, about: null, error: null, busy: false, dirty: false, removing: false };

  constructor(props) {
    super(props);
    // The toolbar follows what is observable, not the state.
    extendObservable(this, { bar: { shown: false, busy: false, dirty: false } }, { bar: observable.ref });
    this.updateBar = action(({ event, busy, dirty }) => {
      this.bar = { shown: event !== null, busy, dirty };
    });
  }

  componentDidUpdate(props, before) {
    if (['event', 'busy', 'dirty'].some((key) => before[key] !== this.state[key])) {
      this.updateBar(this.state);
    }
  }

  componentDidMount() {
    const isNew = this.id === undefined;
    getJson(`${URL}/${isNew ? 'new' : encodeURIComponent(this.id)}`).then((data) => !this.gone && this.setState({ about: { currency: data.currency, hasShop: data.hasShop, clock: data.clock, isOff: minutesOff(data.clock) !== 0 }, event: isNew ? copied : data, dirty: isNew && copied !== null }, () => {
      copied = null;
    }), this.fail);
  }

  componentWillUnmount() {
    this.gone = true;
  }

  get id() {
    return this.props.router.attributes.id;
  }

  fail = (error) => !this.gone && this.setState({ busy: false, error: error.message || translate('yiggle_hive.admin.request_failed') });

  change = (values) => this.setState(({ event }) => ({ dirty: true, event: { ...event, ...values } }));

  with = (change) => (...values) => this.setState(({ event }) => ({ dirty: true, event: change(event, ...values) }));

  start = (key, names) => this.setState({ event: started(key, names), dirty: true });

  save = () => {
    this.setState({ busy: true, error: null });
    sendForJson(this.id === undefined ? 'POST' : 'PUT', this.id === undefined ? URL : `${URL}/${this.id}`, this.state.event).then((event) => {
      snackbarStore.add({ type: 'success', text: t('saved') }, 3000);
      if (this.id === undefined) {
        this.props.router.navigate(EVENT_VIEW, { id: event.id });
      }
      if (!this.gone) {
        this.setState({ event, busy: false, dirty: false });
      }
    }, this.fail);
  };

  copy = () => {
    copied = copyOf(this.state.event, t('copied', { name: this.state.event.title }));
    this.props.router.navigate('yiggle_hive.tickets.new');
  };

  remove = () => sendJson('DELETE', `${URL}/${this.id}`).then(async (response) => {
    if (!response.ok) {
      const { message } = await response.json().catch(() => ({}));
      this.setState({ removing: false });
      this.fail({ message });

      return;
    }
    this.props.router.navigate(LIST_VIEW);
  });

  renderRemoving() {
    return h(ConsequenceDialog, {
      open: this.state.removing,
      title: t('remove_title', { name: this.state.event.title }),
      consequences: [t('remove_text')],
      action: t('remove'),
      cancelText: t('cancel'),
      errorText: translate('yiggle_hive.admin.request_failed'),
      onConfirm: this.remove,
      onCancel: () => this.setState({ removing: false }),
    });
  }

  render() {
    const { event, about, error } = this.state;
    if (about === null) {
      return error === null ? h(Loader) : h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }
    if (event === null) {
      return h(ListFrame, null, h(EventStart, { onStart: this.start }));
    }

    return h(ListFrame, { wide: true }, h('div', { className: styles.stack },
      this.id !== undefined && h('h2', { className: styles.title }, event.title),
      this.id !== undefined && h(EventTabs, { router: this.props.router, disabled: this.state.dirty }),
      error !== null && h(Note, { tone: 'attention' }, error),
      about.isOff && h(Note, { tone: 'attention' }, t('other_clock', { time: timeOf(about.clock) })),
      event.copyOf !== undefined && usesTimes(event) && h(Note, { tone: 'info' }, t('copy_plan')),
      event.calledOff && h(Note, { tone: 'attention' }, t('is_off')),
      h(Card, null, h('div', { className: styles.fields },
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-event-title' }, t('name')),
          h(TextInput, { id: 'hive-event-title', value: event.title, maxLength: 190, autoFocus: event.title === '', onChange: ({ target }) => this.change({ title: target.value }) })),
        h('div', { className: styles.field },
          h(FieldLabel, { htmlFor: 'hive-event-place' }, t('place')),
          h(TextInput, { id: 'hive-event-place', value: event.place, maxLength: 190, 'aria-describedby': 'hive-event-place-hint', onChange: ({ target }) => this.change({ place: target.value }) }),
          h(Hint, { id: 'hive-event-place-hint' }, t('place_text'))))),
      h(PartsCard, { parts: event.parts, onAdd: this.with(withNewPart), onChange: this.with(withPart), onRemove: this.with(withoutPart) }),
      h(KindsCard, { event, ...about, onAdd: this.with(withNewKind), onChange: this.with(withKind), onExtra: this.with(withExtra), onRemove: this.with(withoutKind) }),
      usesTimes(event) && h(TimesOffer, { event, isSaved: this.id !== undefined, onOffer: this.change }),
      this.id !== undefined && h(OfferCard, { event, disabled: this.state.dirty, makesForms: this.props.router.route.options.makesForms, onMade: (form) => this.props.router.navigate(FORM_VIEW, { id: form.id }) }),
      this.renderRemoving()));
  }
}

export default withHelp(EventView, function () {
  const { shown, busy, dirty } = this.bar;
  const isSaved = this.id !== undefined;

  return {
    backButton: { onClick: () => this.props.router.navigate(LIST_VIEW) },
    items: !shown ? [] : [
      { type: 'button', label: t('save'), icon: 'su-save', primary: true, loading: busy, disabled: !dirty, onClick: this.save },
      isSaved && { type: 'button', label: t('copy'), icon: 'su-copy', disabled: dirty, onClick: this.copy },
      isSaved && this.props.router.route.options.removes && { type: 'button', label: t('remove'), icon: 'su-trash-alt', onClick: () => this.setState({ removing: true }) },
    ].filter(Boolean),
  };
});
