import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { momentOfToday } from '../shared/moments';
import { Badge, Button, Card, PillChoices, SearchField } from '../shared/ui';
import { counts, found, isComplete } from './doorCounts';
import { judged, judgedOut, lastVisit } from './doorModel';
import { whenText } from './event/timesModel';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.people.${key}`, parameters);

// Somebody who looks for more types another letter.
const MOST = 50;

const PASSES = { welcome: 'yiggle_hive.tickets.people.let_in', goodbye: 'yiggle_hive.tickets.people.let_out' };

const WALKS = { welcome: 'yiggle_hive.tickets.door.way_start', goodbye: 'yiggle_hive.tickets.door.way_finish' };

function Person({ list, part, ticket, now, isOut, busy, onLetIn, onTakeBack, onBlock, onMove }) {
  const verdict = (isOut ? judgedOut : judged)(list, part, ticket, now);
  const visit = lastVisit(part, ticket);

  return h('li', { className: styles.person },
    h('span', { className: styles.what },
      h('strong', null, ticket.name ?? ticket.reference ?? t('nameless')),
      h('span', { className: styles.sub }, [ticket.label, ticket.reference, ticket.slot && whenText(ticket.slot, interfaceLocale()), visit && t('last', { moment: momentOfToday(visit.at, interfaceLocale()) }), visit?.left && t('left', { moment: momentOfToday(visit.left, interfaceLocale()) })].filter(Boolean).join(' · ')),
      h('span', { className: styles.badges },
        ticket.state === 'cancelled' && h(Badge, { tone: 'danger' }, t('cancelled')),
        ticket.state === 'blocked' && h(Badge, { tone: 'danger' }, t('blocked')),
        isComplete(list, part, ticket) && h(Badge, { tone: 'success', icon: 'check' }, t('did_it')),
        ticket.notes.map((note) => h(Badge, { key: note, tone: 'warning', wrap: true }, note)))),
    h('span', { className: styles.presses },
      onLetIn && PASSES[verdict] !== undefined && h(Button, { variant: 'primary', small: true, disabled: busy, onClick: () => onLetIn(ticket) }, translate((part.leaving === 'finish' ? WALKS : PASSES)[verdict])),
      onTakeBack && visit && ticket.state === 'valid' && h(Button, { small: true, disabled: busy, onClick: () => onTakeBack(ticket) }, t('take_back')),
      onMove && ticket.slot !== null && ticket.state === 'valid' && ticket.entries.length === 0 && h(Button, { variant: 'ghost', small: true, disabled: busy, onClick: () => onMove(ticket) }, t('other_time')),
      onBlock && ticket.state !== 'cancelled' && h(Button, { variant: 'ghost', small: true, disabled: busy, onClick: () => onBlock(ticket) }, ticket.state === 'blocked' ? t('unblock') : t('block'))));
}

const NOW = { return: 'yiggle_hive.tickets.people.inside', finish: 'yiggle_hive.tickets.people.on_the_way' };

/** Everybody with a ticket: to find who forgot it, and to see who is still to come. */
export default function DoorPeople({ list, part, now, ...actions }) {
  const [text, setText] = useState('');
  const [show, setShow] = useState('all');
  const sum = counts(list, part, now);
  const people = found(list, part, text, show, now);

  return h(Card, { as: 'section' },
    h(SearchField, { id: 'hive-door-search', label: t('search'), value: text, onChange: setText }),
    h('div', { className: styles.filters },
      h(PillChoices, { name: 'hive-door-show', legend: t('show'), hideLegend: true, value: show, onChange: setShow, choices: [
        { value: 'all', label: t('all', { count: sum.all }) },
        { value: 'out', label: t('out', { count: sum.out }) },
        { value: 'in', label: t('in', { count: sum.in }) },
        ...(part.leaving === 'free' ? [] : [{ value: 'now', label: translate(NOW[part.leaving], { count: sum.now }) }]),
        ...(part.goal === null ? [] : [{ value: 'complete', label: t('complete', { count: sum.complete }) }]),
      ] })),
    people.length === 0 && h('p', { className: styles.sub, role: 'status' }, t('nobody')),
    h('ul', { className: styles.list }, people.slice(0, MOST).map((ticket) => h(Person, { key: ticket.id, list, part, ticket, now, ...actions }))),
    people.length > MOST && h('p', { className: styles.sub }, t('more', { count: people.length - MOST })));
}
