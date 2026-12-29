import { counts, isOnce } from './counts.js';
import { t } from './page.js';
import { h } from './vendor/preact.js';

const NOW = { return: 'door.short_inside', finish: 'door.short_on_the_way' };

/** Which door this is, and the one number they ask for. */
export function Top({ list, part, now, isLoading }) {
  const sum = counts(list, part, now);
  const [count, words] = part.leaving === 'free'
    ? [sum.in, t(isOnce(list, part) ? 'door.short_in' : 'door.short_today', { all: sum.all })]
    : [sum.now, t(NOW[part.leaving])];

  return h('header', { class: 'top' },
    h('div', null,
      h('h1', null, list.title),
      h('p', { class: 'sub' }, isLoading ? t('door.loading', { count: list.tickets.length }) : list.door.name)),
    h('p', { class: 'sum' }, h('strong', null, count), h('span', { class: 'sub' }, words)));
}
