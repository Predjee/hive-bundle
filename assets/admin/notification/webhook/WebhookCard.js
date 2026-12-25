import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button, Card, ConsequenceDialog, Select, SentenceRow, SwitchRow, TextInput } from '../../shared/ui';
import { WHEN_CHOICES, eventLabel, eventsWithWhen, hasEvent, maskSecret, outcomeOf, shownEvents, whenOf, withEvent } from './webhookRows';
import classes from './WebhookCard.scss';

const h = React.createElement;
export const t = (key, parameters) => translate(`yiggle_hive.webhook.card.${key}`, parameters);

const formatTime = (iso) => new Date(iso).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });

export function Outcome({ result, at }) {
  const outcome = outcomeOf(result);
  const text = at ? t(`outcome.${outcome.key}_at`, { ...outcome.params, time: formatTime(at) }) : t(`outcome.${outcome.key}`, outcome.params);

  return h(Badge, { tone: outcome.tone }, text);
}

/** Under "Advanced" the signing secret. */
export default class WebhookCard extends React.Component {
  state = { advanced: false, history: false, confirmRotate: false };

  get id() {
    return `hive-webhook-${this.props.index}`;
  }

  handleUrl = (event) => this.props.onChange({ ...this.props.row, url: event.target.value });

  handleWhen = (when) => this.props.onChange({ ...this.props.row, events: eventsWithWhen(this.props.row.events, when) });

  handleEvent = (event) => (on) => this.props.onChange({ ...this.props.row, events: withEvent(this.props.row.events, event, on) });

  toggle = (key) => () => this.setState((state) => ({ [key]: !state[key] }));

  handleRotateConfirm = () => this.props.onRotate().then(() => this.setState({ confirmRotate: false }));

  renderSentence() {
    const { row, disabled, onUrlRef } = this.props;

    return h(SentenceRow, null,
      h('label', { htmlFor: `${this.id}-url`, className: classes.word }, t('send_to')),
      h('span', { className: classes.url },
        h(TextInput, {
          id: `${this.id}-url`,
          ref: onUrlRef,
          type: 'url',
          inputMode: 'url',
          autoComplete: 'off',
          value: row.url ?? '',
          placeholder: 'https://',
          disabled,
          onChange: this.handleUrl,
        })),
      h('span', { id: `${this.id}-when`, className: classes.word }, t('when')),
      h(Select, {
        shape: 'pill',
        value: whenOf(row.events),
        items: WHEN_CHOICES.map((when) => ({ value: when, label: t(`when_${when}`) })),
        disabled,
        'aria-labelledby': `${this.id}-when`,
        onChange: this.handleWhen,
      }));
  }

  renderEvents() {
    const { row, disabled } = this.props;

    return h('div', { className: classes.events }, shownEvents(row.events).map((event) => h(SwitchRow, {
      key: event,
      id: `${this.id}-${event}`,
      label: t(eventLabel(event)),
      checked: hasEvent(row.events, event),
      disabled,
      onChange: this.handleEvent(event),
    })));
  }

  renderDelivery() {
    const { delivery } = this.props;
    if (!delivery) {
      return h('div', null, h(Outcome, { result: null }));
    }
    const historyId = `${this.id}-history`;

    return h('div', null,
      h('div', { className: classes.actions },
        h(Outcome, { result: delivery.last, at: delivery.last.attemptedAt }),
        delivery.attempts.length > 1
          ? h(Button, {
            variant: 'ghost',
            small: true,
            'aria-expanded': this.state.history ? 'true' : 'false',
            'aria-controls': this.state.history ? historyId : undefined,
            onClick: this.toggle('history'),
          }, t(this.state.history ? 'history_hide' : 'history_show', { count: delivery.attempts.length }))
          : null),
      this.state.history
        ? h('ul', { id: historyId, 'aria-label': t('history_title'), className: classes.history }, delivery.attempts.map((attempt, position) =>
          h('li', { key: position }, h(Outcome, { result: attempt, at: attempt.attemptedAt }))))
        : null);
  }

  renderTest() {
    const { saved, testing, testResult, onTest, disabled } = this.props;

    return h('div', { className: classes.actions },
      h(Button, {
        small: true,
        icon: 'mail',
        disabled: disabled || !saved || testing,
        'aria-busy': testing ? 'true' : undefined,
        onClick: onTest,
      }, t('test')),
      !saved ? h('p', { className: classes.hint }, t('save_first')) : null,
      h('span', { role: 'status' }, testResult ? h(Outcome, { result: testResult }) : null));
  }

  renderAdvanced() {
    const { row, secret, saved, rotating, disabled, onCopy } = this.props;
    if (!this.state.advanced) {
      return null;
    }
    if (!row.id) {
      return h('div', { id: `${this.id}-advanced`, className: classes.advanced }, h('p', { className: classes.hint }, t('secret_after_save')));
    }

    return h('div', { id: `${this.id}-advanced`, className: classes.advanced },
      h('h4', { className: classes.subtitle }, t('secret')),
      h('p', { className: classes.hint }, t('secret_info')),
      h('div', { className: classes.actions },
        h('span', { className: classes.secret, role: 'img', 'aria-label': t('secret_masked') }, maskSecret(secret)),
        h(Button, { small: true, icon: 'copy', onClick: onCopy }, t('copy')),
        h(Button, {
          small: true,
          icon: 'refresh',
          disabled: disabled || !saved || rotating,
          'aria-busy': rotating ? 'true' : undefined,
          onClick: this.toggle('confirmRotate'),
        }, t('rotate'))),
      h(ConsequenceDialog, {
        open: this.state.confirmRotate,
        title: t('rotate_title'),
        consequences: [t('rotate_text')],
        action: t('rotate_confirm'),
        cancelText: translate('sulu_admin.cancel'),
        errorText: t('request_failed'),
        onConfirm: this.handleRotateConfirm,
        onCancel: this.toggle('confirmRotate'),
      }));
  }

  render() {
    const { index, disabled, onRemove } = this.props;

    return h(Card, { role: 'group', 'aria-labelledby': `${this.id}-title` },
      h('div', { className: classes.card },
        h('div', { className: classes.head },
          h('h3', { id: `${this.id}-title`, className: classes.title }, t('title', { number: index + 1 })),
          h(Button, { variant: 'ghost', iconOnly: true, icon: 'trash', disabled, onClick: onRemove }, t('remove'))),
        this.renderSentence(),
        this.renderEvents(),
        this.renderDelivery(),
        this.renderTest(),
        h('div', null,
          h(Button, {
            variant: 'ghost',
            small: true,
            icon: 'chevronDown',
            'aria-expanded': this.state.advanced ? 'true' : 'false',
            'aria-controls': this.state.advanced ? `${this.id}-advanced` : undefined,
            onClick: this.toggle('advanced'),
          }, t(this.state.advanced ? 'advanced_hide' : 'advanced_show'))),
        this.renderAdvanced()));
  }
}
