import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Note } from '../../shared/ui';
import { isFinished, progressOf } from './bulkScope';
import styles from './BulkJobProgress.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.bulk.${key}`, parameters);

/** How far a change got; when it is done, how many changed and which products refused, with the reason. */
export default function BulkJobProgress({ job }) {
  const finished = isFinished(job);

  return h('div', { className: styles.progress },
    h('div', { className: styles.bar, role: 'progressbar', 'aria-valuemin': 0, 'aria-valuemax': job.total, 'aria-valuenow': job.done, 'aria-label': t('progress') },
      h('span', { className: styles.fill, style: { '--hive-progress': `${Math.round(progressOf(job) * 100)}%` } })),
    h('p', { className: styles.counts, 'aria-live': 'polite' },
      finished ? t('finished', { changed: job.changed, refused: job.refused }) : t('running', { done: job.done, total: job.total })),
    finished && job.refused > 0 && h(Note, { tone: 'attention' },
      h('ul', { className: styles.refusals }, job.refusals.map((refusal) => h('li', { key: refusal.productId },
        h(Badge, { tone: 'danger' }, refusal.name), ' ', refusal.reason)))),
    finished && job.refused > job.refusals.length && h('p', { className: styles.more }, t('more_refused', { count: job.refused - job.refusals.length })));
}
