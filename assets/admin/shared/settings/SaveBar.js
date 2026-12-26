import React, { useRef } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import Button from '../ui/Button';
import Icon from '../ui/Icon';
import { useRoomAbove } from '../ui/inView';
import { NOT_SAVED_YET } from './documentModel';
import styles from './SaveBar.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.settings.${key}`, parameters);

/**
 * Right after a save the status briefly shows a tick. `saveLabel` names another primary action, `canSave` allows it without
 * changes, and `secondary` is another way to save: `{ label, onClick }`, shown without changes too when `always`.
 */
export default function SaveBar({ state, changedCount, saving, justSaved, onSave, onUndo, saveLabel = null, canSave = false, secondary = null }) {
  const dirty = changedCount > 0;
  const bar = useRef(null);
  useRoomAbove(bar);

  return h('div', {
    ref: bar,
    className: styles.bar,
    role: 'region',
    'aria-label': t('save_bar'),
    'data-dirty': dirty ? 'true' : 'false',
    'data-new': state.key === NOT_SAVED_YET ? 'true' : 'false',
    'data-saved': justSaved && !dirty ? 'true' : 'false',
  },
  h('p', { className: styles.status, role: 'status', 'aria-live': 'polite' },
    justSaved && !dirty ? h('span', { className: styles.tick }, h(Icon, { name: 'check', size: 14 })) : null,
    translate(state.key, state.parameters)),
  h('div', { className: styles.actions },
    dirty && !saving ? h(Button, { variant: 'secondary', onClick: onUndo }, t('undo')) : null,
    secondary && (dirty || secondary.always) ? h(Button, { variant: 'secondary', disabled: saving, onClick: secondary.onClick }, secondary.label) : null,
    h(Button, {
      variant: 'primary',
      icon: saving ? null : 'check',
      disabled: (!dirty && !canSave) || saving,
      'aria-busy': saving ? 'true' : undefined,
      onClick: onSave,
    }, saveLabel ?? translate('sulu_admin.save'))));
}
