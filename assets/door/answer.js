import { locale, t } from './page.js';
import { h } from './vendor/preact.js';
import { Button, Icon } from './ui.js';
import { momentText } from './when.js';

/** Big enough to see from the corner of an eye. `moment` is when it was used, or when it starts; `left` is null for a ticket that is for once. */
export function Answer({ answer, isOut, finishes, onUndo, onMore, onAnyway }) {
  if (answer === null) {
    return h('div', { class: 'answer', role: 'status' }, h('p', { class: 'sub' }, t('answer.waiting')));
  }
  const { admission, ticket, moment, parts, left } = answer;
  const isGood = ['welcome', 'goodbye'].includes(admission);

  return h('div', { key: answer.key, class: `answer ${isGood ? 'good' : 'bad'}`, role: 'status' },
    h(Icon, { name: isGood ? 'check' : 'x', size: 56 }),
    h('div', { class: 'what' },
      h('strong', { class: 'verdict' }, t(`answer.${admission === 'goodbye' && finishes ? 'finished' : admission}`, { moment: momentText(moment, locale), parts: parts.join(', ') })),
      ticket && h('span', { class: 'name' }, ticket.name ?? ticket.reference ?? ticket.label),
      ticket?.label && h('span', null, ticket.label),
      admission === 'welcome' && left !== null && h('span', null, t('answer.times_left', { left })),
      ticket?.notes.map((note) => h('span', { key: note, class: 'badge wait' }, note))),
    h('div', { class: 'presses' },
      onMore && h(Button, { small: true, onClick: onMore }, t('door.one_more')),
      onAnyway && h(Button, { small: true, onClick: onAnyway }, isOut ? t('door.anyway_out') : t('door.anyway')),
      isGood && onUndo && h(Button, { small: true, onClick: onUndo }, t('door.undo'))));
}
