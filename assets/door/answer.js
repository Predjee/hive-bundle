import { useEffect, useRef } from './vendor/hooks.js';
import { h } from './vendor/preact.js';
import { locale, t } from './page.js';
import { Button, Icon } from './ui.js';
import { hoursText, momentText } from './when.js';

/** Long enough to look up from the ticket. */
const GLANCE = 2500;

export const isGood = (answer) => ['welcome', 'goodbye'].includes(answer.admission);

/** Whether somebody has to read it, or do something, before the next one. */
const asksAttention = ({ also, left, ticket, ...answer }) => !isGood(answer) || also.length > 0 || left !== null || (ticket?.notes.length ?? 0) > 0;

const REASONS = ['already_in', 'used_up', 'not_included', 'too_early', 'not_in', 'no_connection'];

const titleOf = ({ admission }, finishes) => t(`answer.${admission === 'goodbye' && finishes ? 'finished' : admission}`);

const reasonOf = ({ admission, moment, parts }) => (REASONS.includes(admission) ? t(`answer.${admission}_text`, { moment: momentText(moment, locale), parts: parts.join(', ') }) : null);

/** The whole screen, to see from the corner of an eye. The camera goes on behind it: the next ticket takes its place. */
function Shown({ answer, isOut, finishes, onUndo, onMore, onAnyway, onTime, onNext }) {
  const { ticket, left, also } = answer;
  const next = useRef(onNext);
  next.current = onNext;
  useEffect(() => {
    if (asksAttention(answer)) {
      return undefined;
    }
    const timer = window.setTimeout(() => next.current(), GLANCE);

    return () => window.clearTimeout(timer);
  }, [answer.key]);
  const reason = reasonOf(answer);
  const said = [...also.map((one) => `${one.name}: ${hoursText(one.slot, locale, t('time.all_day'))}`), ...(ticket?.notes ?? [])];

  return h('div', { class: `answer ${isGood(answer) ? 'good' : 'bad'}` },
    h('div', { class: 'verdict' },
      h(Icon, { name: isGood(answer) ? 'check' : 'x', size: 150 }),
      h('strong', { class: 'title' }, titleOf(answer, finishes)),
      reason !== null && h('p', { class: 'reason' }, reason),
      ticket && h('p', { class: 'name' }, ticket.name ?? ticket.reference ?? ticket.label),
      ticket?.label && ticket.name && h('p', { class: 'label' }, ticket.label),
      answer.admission === 'welcome' && left !== null && h('p', { class: 'label' }, t('answer.times_left', { left }))),
    said.length > 0 && h('div', { class: 'also' }, h('strong', null, t('answer.also')), said.map((one) => h('span', { key: one }, one))),
    h('div', { class: 'grid' },
      onMore && h(Button, { onClick: onMore }, t('door.one_more')),
      onAnyway && h(Button, { onClick: onAnyway }, t(isOut ? 'door.anyway_out' : 'door.anyway')),
      onTime && h(Button, { onClick: onTime }, t('people.other_time')),
      isGood(answer) && onUndo && h(Button, { onClick: onUndo }, t('door.undo')),
      h(Button, { tone: 'primary', onClick: onNext }, t('door.next'))));
}

/** The words are read out, also for who does not see the colour. */
export const Answer = ({ answer, ...rest }) => h('div', { role: 'status' }, answer !== null && h(Shown, { key: answer.key, answer, ...rest }));
