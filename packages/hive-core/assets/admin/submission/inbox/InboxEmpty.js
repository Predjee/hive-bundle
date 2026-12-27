import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { WorkspaceEmpty } from '../../shared/workspace';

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
  if (state === 'none') {
    return h(WorkspaceEmpty, {
      message: t('empty.nobody'),
      next: nextStep(store),
      action: store.published ? null : { label: t('empty.put_online'), primary: true, onClick: onPutOnline },
    });
  }

  const message = store.trimmedSearch !== ''
    ? t('empty.search', { search: store.trimmedSearch })
    : store.filtering ? t('empty.filters') : t(`empty.chip.${KNOWN_CHIPS.includes(store.chip) ? store.chip : 'other'}`);

  return h(WorkspaceEmpty, { message, action: { label: t('empty.show_all'), onClick: store.showAll } });
}

export default observer(InboxEmpty);
