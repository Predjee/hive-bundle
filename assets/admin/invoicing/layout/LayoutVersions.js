import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { Badge, Button, EmptyState, Note, visuallyHidden } from '../../shared/ui';
import { t } from './editorText';

const h = React.createElement;

/** Every saved version, newest first; a version opens to look at, never to change. */
export default function LayoutVersions({ versions, failed, titleId, formatDate, onOpen, onBack }) {
  let content;
  if (failed) {
    content = h(Note, { tone: 'attention' }, t('versions_load_failed'));
  } else if (versions === null) {
    content = h(Loader);
  } else if (versions.length === 0) {
    content = h(EmptyState, { allClear: true, title: t('versions_none') });
  } else {
    content = h('table', { className: 'yh-il-versions__table' },
      h('caption', { className: 'yh-il-versions__caption' }, t('versions_help')),
      h('thead', null, h('tr', null,
        h('th', { scope: 'col' }, t('versions_number')),
        h('th', { scope: 'col' }, t('versions_saved_at')),
        h('th', { scope: 'col' }, t('versions_saved_by')),
        h('th', { scope: 'col', className: 'yh-il-versions__count' }, t('versions_invoices')),
        h('th', { scope: 'col' }, h('span', { style: visuallyHidden }, t('versions_open'))))),
      h('tbody', null, versions.map((version) => h('tr', { key: version.id },
        h('th', { scope: 'row' },
          t('versions_name', { number: version.number }),
          version.current ? h('span', { className: 'yh-il-versions__badge' }, h(Badge, { tone: 'success' }, t('versions_current'))) : null),
        h('td', null, formatDate(version.savedAt)),
        h('td', null, version.savedBy ?? h('span', { className: 'yh-il-versions__unknown' }, t('versions_saved_by_unknown'))),
        h('td', { className: 'yh-il-versions__count' }, version.invoices),
        h('td', { className: 'yh-il-versions__action' },
          h(Button, { small: true, icon: 'eye', onClick: () => onOpen(version) }, t('versions_open_number', { number: version.number })))))));
  }

  return h('section', { className: 'yh-il-versions', 'aria-labelledby': titleId },
    h('div', { className: 'yh-il-versions__header' },
      h('h2', { id: titleId, tabIndex: -1, className: 'yh-il-versions__title' }, t('versions_title')),
      h(Button, { small: true, variant: 'ghost', icon: 'chevronLeft', onClick: onBack }, t('versions_back'))),
    content);
}
