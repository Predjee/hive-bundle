import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card } from '../../shared/ui';
import SubmissionDetail from '../SubmissionDetail';
import styles from './InboxView.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);

/** The chosen submission next to the list, or on its own with a way back on a narrow screen. */
const InboxPane = React.forwardRef(function InboxPane({ id, name, hasRows, narrow, editable, deletable, onKeyDown, onBack, onChanged, onDelete }, ref) {
  return h(Card, {
    as: 'section',
    id: 'hive-inbox-pane',
    ref,
    tabIndex: -1,
    'aria-label': name || t('pane'),
    'aria-live': 'polite',
    flush: true,
    className: styles.pane,
    onKeyDown,
  },
  narrow
    ? h('div', { className: styles.back }, h(Button, { variant: 'ghost', small: true, icon: 'chevronLeft', onClick: onBack }, t('back_to_list')))
    : null,
  id
    ? h(SubmissionDetail, { key: id, id, name, editable, deletable, onChanged, onDelete })
    : hasRows ? h('p', { className: styles.hint }, t('pick_someone')) : null);
});

export default InboxPane;
