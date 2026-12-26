import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { interfaceDate } from '../../shared/interfaceLocale';
import { Badge, Button, EmptyState, Note, VisuallyHidden } from '../../shared/ui';
import { t } from './editorText';
import styles from './LayoutVersions.scss';

const h = React.createElement;

function savedBy(version) {
  if (version.houseStyleOnly) {
    return t('versions_house_style_changed');
  }

  return version.savedBy ?? h('span', { className: styles.unknown }, t('versions_saved_by_unknown'));
}

/** Every saved version, newest first; a version opens to look at, never to change. */
export default function LayoutVersions({ versions, failed, titleId, onOpen, onBack }) {
  let content;
  if (failed) {
    content = h(Note, { tone: 'attention' }, t('versions_load_failed'));
  } else if (versions === null) {
    content = h(Loader);
  } else if (versions.length === 0) {
    content = h(EmptyState, { allClear: true, title: t('versions_none') });
  } else {
    content = h('table', { className: styles.table },
      h('caption', { className: styles.caption }, t('versions_help')),
      h('thead', null, h('tr', null,
        h('th', { scope: 'col' }, t('versions_number')),
        h('th', { scope: 'col' }, t('versions_saved_at')),
        h('th', { scope: 'col' }, t('versions_saved_by')),
        h('th', { scope: 'col', className: styles.count }, t('versions_invoices')),
        h('th', { scope: 'col' }, h(VisuallyHidden, null, t('versions_open'))))),
      h('tbody', null, versions.map((version) => h('tr', { key: version.id },
        h('th', { scope: 'row' },
          t('versions_name', { number: version.number }),
          version.current ? h('span', { className: styles.badge }, h(Badge, { tone: 'success' }, t('versions_current'))) : null),
        h('td', null, interfaceDate(version.savedAt)),
        h('td', null, savedBy(version)),
        h('td', { className: styles.count }, version.invoices),
        h('td', { className: styles.action },
          h(Button, { small: true, icon: 'eye', onClick: () => onOpen(version) }, t('versions_open_number', { number: version.number })))))));
  }

  return h('section', { className: styles.versions, 'aria-labelledby': titleId },
    h('div', { className: styles.header },
      h('h2', { id: titleId, tabIndex: -1, className: styles.title }, t('versions_title')),
      h(Button, { small: true, variant: 'ghost', icon: 'chevronLeft', onClick: onBack }, t('versions_back'))),
    content);
}
