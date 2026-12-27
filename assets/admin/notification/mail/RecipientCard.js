import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import ConditionBuilder from '../../form/ConditionBuilder';
import { Button, Card, FieldLabel, Select, TextInput } from '../../shared/ui';
import { RECEIVER_TYPES, nameOf, receiverTypeOf } from './recipientRows';
import classes from './RecipientCard.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.email.${key}`, parameters);

export default class RecipientCard extends React.Component {
  get id() {
    return `hive-recipient-${this.props.index}`;
  }

  change(changes) {
    this.props.onChange({ ...this.props.row, ...changes });
  }

  handleEmail = (event) => this.change({ email: event.target.value });

  handleName = (event) => this.change({ name: nameOf(event.target.value) });

  handleReceiverType = (receiverType) => this.change({ receiverType });

  handleConditions = (conditions) => this.change({ conditions });

  renderInput(name, label, attributes) {
    return h('div', null,
      h(FieldLabel, { htmlFor: `${this.id}-${name}` }, label),
      h(TextInput, { id: `${this.id}-${name}`, autoComplete: 'off', disabled: this.props.disabled, ...attributes }));
  }

  render() {
    const { index, row, disabled, dataPath, formInspector, schemaOptions, onEmailRef, onFinish, onRemove } = this.props;

    return h(Card, { role: 'group', 'aria-labelledby': `${this.id}-title` },
      h('div', { className: classes.card },
        h('div', { className: classes.head },
          h('h3', { id: `${this.id}-title`, className: classes.title }, t('recipient_title', { number: index + 1 })),
          h(Button, { variant: 'ghost', small: true, iconOnly: true, icon: 'trash', disabled, onClick: onRemove }, t('recipient_remove'))),
        h('div', { className: classes.fields },
          this.renderInput('email', t('receiver_email'), {
            ref: onEmailRef, type: 'email', inputMode: 'email', required: true, value: row.email ?? '', onChange: this.handleEmail,
          }),
          this.renderInput('name', t('receiver_name'), { type: 'text', value: row.name ?? '', onChange: this.handleName }),
          h('div', null,
            h(FieldLabel, { htmlFor: `${this.id}-type` }, t('recipient_receives')),
            h(Select, {
              id: `${this.id}-type`,
              value: receiverTypeOf(row),
              items: RECEIVER_TYPES.map((type) => ({ value: type, label: t(`choices.${type}`) })),
              disabled,
              onChange: this.handleReceiverType,
            }))),
        h('div', { role: 'group', 'aria-labelledby': `${this.id}-rule`, className: classes.rule },
          h('h4', { id: `${this.id}-rule`, className: classes.subtitle }, translate('yiggle_hive.form.condition.receiver_title')),
          h(ConditionBuilder, {
            value: row.conditions ?? null,
            dataPath: `${dataPath}/${index}/conditions`,
            formInspector,
            schemaOptions: { ...schemaOptions, scope: { name: 'scope', value: 'receiver' } },
            disabled,
            onChange: this.handleConditions,
            onFinish,
          }))));
  }
}
