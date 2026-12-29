import { isGood } from './answer.js';
import { t } from './page.js';
import { h } from './vendor/preact.js';
import { Button, Choices, Note } from './ui.js';

const WAYS = { return: { in: 'door.way_in', out: 'door.way_out' }, finish: { in: 'door.way_start', out: 'door.way_finish' } };

/** Minutes. */
const MOST_OFF = 2;

const notes = ({ offline, said }, { minutesOff, queue }) => [
  offline && t('door.offline', { count: queue.waiting().length }),
  said,
  Math.abs(minutesOff) > MOST_OFF && t('door.wrong_clock', { minutes: Math.abs(minutesOff) }),
].filter(Boolean).map((text) => h(Note, { key: text }, text));

/** Who came in last: a mistake shows a moment later. */
const Last = ({ answer, onUndo }) => h('div', { class: 'last' },
  h('span', null, answer.ticket.name ?? answer.ticket.reference ?? answer.ticket.label),
  h(Button, { small: true, onClick: onUndo }, t('door.undo')));

/** Under the camera, where a thumb gets to: what this door checks, and what else it does. */
export function Panel({ list, part, isOut, state, sync, scanner, onPart, onWay, onUndo, onFind, onSell }) {
  const ways = Object.entries(WAYS[part.leaving] ?? {});
  const { answer, seen } = state;

  return h('section', { class: 'panel' },
    list.parts.length > 1 && h(Choices, { name: 'door-part', legend: t('door.checks'), hidesLegend: true, value: part.id, onChange: onPart, choices: list.parts.map((one) => ({ value: one.id, label: one.name })) }),
    ways.length > 0 && h(Choices, { name: 'door-way', legend: t('door.way'), hidesLegend: true, value: isOut ? 'out' : 'in', onChange: onWay, choices: ways.map(([value, label]) => ({ value, label: t(label) })) }),
    notes(state, sync),
    answer !== null && seen && answer.ticket !== null && isGood(answer) && h(Last, { answer, onUndo }),
    h('div', { class: 'grid' },
      h(Button, { onClick: onFind }, t('door.find')),
      list.door.sells && h(Button, { onClick: onSell }, t('door.sell')),
      scanner));
}
