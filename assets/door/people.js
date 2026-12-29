import { counts, found, isComplete, isOnce } from './counts.js';
import { useState } from './vendor/hooks.js';
import { judged, judgedOut, lastVisit, slotAt, timeToMove } from './model.js';
import { locale, t } from './page.js';
import { h } from './vendor/preact.js';
import { Button, Choices, Sheet } from './ui.js';
import { momentText, whenText } from './when.js';

// Somebody who looks for more types another letter.
const MOST = 50;

const PASSES = { welcome: 'people.let_in', goodbye: 'people.let_out' };

const WALKS = { welcome: 'door.way_start', goodbye: 'door.way_finish' };

function Person({ list, part, ticket, now, isOut, busy, onLetIn, onTakeBack, onBlock, onMove }) {
  const verdict = (isOut ? judgedOut : judged)(list, part, ticket, now);
  const visit = lastVisit(part, ticket);

  return h('li', { class: 'person' },
    h('span', { class: 'what' },
      h('strong', null, ticket.name ?? ticket.reference ?? t('people.nameless')),
      h('span', { class: 'sub' }, [ticket.label, ticket.reference, slotAt(part, ticket) && whenText(slotAt(part, ticket), locale), visit && t('people.last', { moment: momentText(visit.at, locale) }), visit?.left && t('people.left', { moment: momentText(visit.left, locale) })].filter(Boolean).join(' · ')),
      h('span', { class: 'presses' },
        ticket.state === 'cancelled' && h('span', { class: 'badge stop' }, t('people.cancelled')),
        ticket.state === 'blocked' && h('span', { class: 'badge stop' }, t('people.blocked')),
        isComplete(list, part, ticket) && h('span', { class: 'badge fine' }, t('people.did_it')),
        ticket.notes.map((note) => h('span', { key: note, class: 'badge wait' }, note)))),
    h('span', { class: 'presses' },
      PASSES[verdict] !== undefined && h(Button, { tone: 'primary', small: true, disabled: busy, onClick: () => onLetIn(ticket) }, t((part.leaving === 'finish' ? WALKS : PASSES)[verdict])),
      visit && ticket.state === 'valid' && h(Button, { small: true, disabled: busy, onClick: () => onTakeBack(ticket) }, t('people.take_back')),
      timeToMove(part, ticket) !== null && h(Button, { small: true, disabled: busy, onClick: () => onMove(ticket) }, t('people.other_time')),
      onBlock && ticket.state !== 'cancelled' && h(Button, { small: true, disabled: busy, onClick: () => onBlock(ticket) }, ticket.state === 'blocked' ? t('people.unblock') : t('people.block'))));
}

const COUNTED = { return: 'door.now_inside', finish: 'door.now_on_the_way' };

const NOW = { return: 'people.inside', finish: 'people.on_the_way' };

/** Everybody with a ticket: to find who forgot it, and to see who is still to come. */
export function People({ list, part, now, onStop, onClose, ...actions }) {
  const [text, setText] = useState('');
  const [show, setShow] = useState('all');
  const sum = counts(list, part, now);
  const people = found(list, part, text, show, now);

  return h(Sheet, { title: t('door.find'), isTall: true, onClose },
    h('p', { class: 'sub' }, [t(isOnce(list, part) && part.leaving === 'free' ? 'door.counter' : 'door.counter_today', { in: sum.in, all: sum.all }), part.leaving !== 'free' && t(COUNTED[part.leaving], { count: sum.now })].filter(Boolean).join(' · ')),
    h('label', { class: 'unseen', for: 'door-search' }, t('people.search')),
    h('input', { id: 'door-search', type: 'search', value: text, placeholder: t('people.search'), autocomplete: 'off', onInput: ({ target }) => setText(target.value) }),
    h(Choices, { name: 'door-show', legend: t('people.show'), hidesLegend: true, value: show, onChange: setShow, choices: [
      { value: 'all', label: t('people.all', { count: sum.all }) },
      { value: 'out', label: t('people.out', { count: sum.out }) },
      { value: 'in', label: t('people.in', { count: sum.in }) },
      ...(part.leaving === 'free' ? [] : [{ value: 'now', label: t(NOW[part.leaving], { count: sum.now }) }]),
      ...(part.goal === null ? [] : [{ value: 'complete', label: t('people.complete', { count: sum.complete }) }]),
    ] }),
    people.length === 0 && h('p', { class: 'sub', role: 'status' }, t('people.nobody')),
    h('ul', null, people.slice(0, MOST).map((ticket) => h(Person, { key: ticket.id, list, part, ticket, now, ...actions }))),
    people.length > MOST && h('p', { class: 'sub' }, t('people.more', { count: people.length - MOST })),
    h('div', { class: 'presses end' },
      h(Button, { small: true, onClick: onStop }, t('phone.stop')),
      h(Button, { tone: 'primary', onClick: onClose }, t('sales.cancel'))));
}
