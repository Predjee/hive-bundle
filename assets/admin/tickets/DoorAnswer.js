import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { momentOfToday } from '../shared/moments';
import { Button, Icon, classNames } from '../shared/ui';
import styles from './Tickets.scss';

const h = React.createElement;

const TEXTS = {
  welcome: 'yiggle_hive.tickets.answer.welcome',
  already_in: 'yiggle_hive.tickets.answer.already_in',
  blocked: 'yiggle_hive.tickets.answer.blocked',
  cancelled: 'yiggle_hive.tickets.answer.cancelled',
  too_early: 'yiggle_hive.tickets.answer.too_early',
  too_late: 'yiggle_hive.tickets.answer.too_late',
  unknown: 'yiggle_hive.tickets.answer.unknown',
  no_connection: 'yiggle_hive.tickets.answer.no_connection',
};

/** Big enough to see from the corner of an eye. */
export default function DoorAnswer({ answer, onUndo }) {
  if (answer === null) {
    return h('div', { className: styles.answer, role: 'status' }, h('p', { className: styles.waiting }, translate('yiggle_hive.tickets.answer.waiting')));
  }
  const { admission, ticket, visit } = answer;
  const isGood = admission === 'welcome';
  const text = translate(TEXTS[admission], { moment: momentOfToday(visit?.at, interfaceLocale()) });

  return h('div', { key: answer.key, className: classNames(styles.answer, isGood ? styles.good : styles.bad), role: 'status' },
    h(Icon, { name: isGood ? 'check' : 'x', size: 56 }),
    h('div', { className: styles.what },
      h('strong', { className: styles.verdict }, text),
      ticket && h('span', { className: styles.name }, ticket.name ?? ticket.reference),
      ticket?.kind && h('span', null, ticket.kind),
      ticket?.notes.map((note) => h('span', { key: note, className: styles.toKnow }, note))),
    isGood && onUndo && h(Button, { small: true, onClick: onUndo }, translate('yiggle_hive.tickets.door.undo')));
}
