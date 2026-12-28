import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson } from '../request';
import { Note } from '../ui';
import styles from './WorkStoppedNote.scss';

const h = React.createElement;

const ENDPOINT = '/admin/api/hive/processing/notice';
const AGAIN = 2 * 60 * 1000;
const NOTHING = { waiting: 0, failed: 0 };

/** Says on the screen of whoever customers call that mails and invoices do not go out, and that nothing is lost. */
export default function WorkStoppedNote() {
  const [work, setWork] = useState(NOTHING);

  useEffect(() => {
    let current = true;
    // Not knowing is no reason to worry anybody.
    const ask = () => getJson(ENDPOINT).then((data) => current && setWork({ ...NOTHING, ...data }), () => undefined);
    ask();
    const timer = setInterval(ask, AGAIN);

    return () => {
      current = false;
      clearInterval(timer);
    };
  }, []);

  if (work.waiting > 0) {
    return h('div', { role: 'status', className: styles.note }, h(Note, { tone: 'attention' }, translate('yiggle_hive.processing.notice.waiting', { count: work.waiting })));
  }

  return work.failed > 0 ? h('div', { role: 'status', className: styles.note }, h(Note, { tone: 'attention' }, translate('yiggle_hive.processing.notice.failed', { count: work.failed }))) : null;
}
