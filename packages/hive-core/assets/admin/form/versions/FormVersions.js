import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceDateTime } from '../../shared/interfaceLocale';
import { Badge, Button, EmptyState, Hint } from '../../shared/ui';
import styles from './FormVersions.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.versions.${key}`, parameters);

function published({ publishedAt, publishedBy }) {
  if (publishedAt === null) {
    return t('unknown');
  }
  const date = interfaceDateTime(publishedAt);

  return publishedBy === null ? date : t('published', { date, name: publishedBy });
}

/** What visitors got, newest first, each with a way to go on from there; the live one only while the builder differs from it. */
export default function FormVersions({ versions, changesWaiting, busy, onRestore }) {
  if (versions.length === 0) {
    return h(EmptyState, { allClear: true, title: t('none') });
  }

  return h('div', null,
    h(Hint, { as: 'p' }, t('help')),
    h('ul', { className: styles.versions }, versions.map((version) => h('li', { key: version.number, className: styles.version },
      h('div', { className: styles.about },
        h('p', { className: styles.name },
          t('number', { number: version.number }),
          version.live ? h('span', { className: styles.live }, h(Badge, { tone: 'success' }, t('live'))) : null),
        h('p', { className: styles.meta }, `${published(version)} · ${t('questions', { count: version.questions })}`)),
      version.live && !changesWaiting
        ? null
        : h(Button, { small: true, disabled: busy, 'aria-label': t('restore_number', { number: version.number }), onClick: () => onRestore(version) }, t('restore'))))));
}
