import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { momentOfToday } from '../shared/moments';
import { Button, Icon, classNames } from '../shared/ui';
import styles from './Tickets.scss';

const h = React.createElement;

const TEXTS = {
  goodbye: 'yiggle_hive.tickets.answer.goodbye',
  finished: 'yiggle_hive.tickets.answer.finished',
  not_in: 'yiggle_hive.tickets.answer.not_in',
  welcome: 'yiggle_hive.tickets.answer.welcome',
  already_in: 'yiggle_hive.tickets.answer.already_in',
  used_up: 'yiggle_hive.tickets.answer.used_up',
  not_included: 'yiggle_hive.tickets.answer.not_included',
  blocked: 'yiggle_hive.tickets.answer.blocked',
  cancelled: 'yiggle_hive.tickets.answer.cancelled',
  too_early: 'yiggle_hive.tickets.answer.too_early',
  too_late: 'yiggle_hive.tickets.answer.too_late',
  unknown: 'yiggle_hive.tickets.answer.unknown',
  no_connection: 'yiggle_hive.tickets.answer.no_connection',
};

/** Big enough to see from the corner of an eye. `moment` is when it was used, or when it starts; `left` is null for a ticket that is for once. */
export default function DoorAnswer({ answer, isOut, finishes, onUndo, onMore, onAnyway }) {
  if (answer === null) {
    return h('div', { className: styles.answer, role: 'status' }, h('p', { className: styles.waiting }, translate('yiggle_hive.tickets.answer.waiting')));
  }
  const { admission, ticket, moment, parts, left } = answer;
  const isGood = ['welcome', 'goodbye'].includes(admission);
  const text = translate(TEXTS[admission === 'goodbye' && finishes ? 'finished' : admission], { moment: momentOfToday(moment, interfaceLocale()), parts: parts.join(', ') });

  return h('div', { key: answer.key, className: classNames(styles.answer, isGood ? styles.good : styles.bad), role: 'status' },
    h(Icon, { name: isGood ? 'check' : 'x', size: 56 }),
    h('div', { className: styles.what },
      h('strong', { className: styles.verdict }, text),
      ticket && h('span', { className: styles.name }, ticket.name ?? ticket.reference ?? ticket.label),
      ticket?.label && h('span', null, ticket.label),
      admission === 'welcome' && left !== null && h('span', null, translate('yiggle_hive.tickets.answer.times_left', { left })),
      ticket?.notes.map((note) => h('span', { key: note, className: styles.toKnow }, note))),
    h('div', { className: styles.presses },
      onMore && h(Button, { small: true, onClick: onMore }, translate('yiggle_hive.tickets.door.one_more')),
      onAnyway && h(Button, { small: true, onClick: onAnyway }, isOut ? translate('yiggle_hive.tickets.door.anyway_out') : translate('yiggle_hive.tickets.door.anyway')),
      isGood && onUndo && h(Button, { small: true, onClick: onUndo }, translate('yiggle_hive.tickets.door.undo'))));
}
