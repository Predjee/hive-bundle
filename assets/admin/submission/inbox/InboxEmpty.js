import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../../shared/ui';
import styles from './InboxView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);
const KNOWN_CHIPS = ['all', 'to_do', 'awaiting_payment', 'refunded', 'charged_back', 'cancelled'];

function nextStep(store) {
  if (!store.published) {
    return t('empty.draft');
  }

  return store.pages.length === 0 ? t('empty.no_page') : t('empty.on_pages', { pages: store.pages.join(', ') });
}

/** Why the list is empty and what to do: put the form online when nobody answered yet, or show everyone again. */
function InboxEmpty({ state, store, onPutOnline }) {
  if (state === 'nobody') {
    return h('div', { className: styles.empty },
      h('p', null, t('empty.nobody')),
      h('p', null, nextStep(store)),
      store.published ? null : h(Button, { variant: 'primary', onClick: onPutOnline }, t('empty.put_online')));
  }

  const message = store.trimmedSearch !== ''
    ? t('empty.search', { search: store.trimmedSearch })
    : store.filtering ? t('empty.filters') : t(`empty.chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'other'}`);

  return h('div', { className: styles.empty },
    h('p', null, message),
    h(Button, { variant: 'ghost', small: true, onClick: store.showAll }, t('empty.show_all')));
}

export default observer(InboxEmpty);
