import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../ui';
import styles from './Workspace.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.workspace.${key}`);

/** Why the list is not there: an ended login asks to log in again, any other failure to reload. */
export default function WorkspaceFailure({ failure }) {
  const session = failure === 'session';

  return h('div', { role: 'alert', className: styles.failure },
    h('p', null, session ? t('session_ended') : t('load_error')),
    h(Button, { variant: session ? 'primary' : 'secondary', small: true, icon: 'refresh', onClick: () => window.location.reload() }, session ? t('log_in_again') : t('reload')));
}
