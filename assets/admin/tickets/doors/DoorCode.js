import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Dialog, Note } from '../../shared/ui';
import styles from '../Tickets.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.tickets.doors.${key}`);

/** The code a phone scans to become this door. */
export default function DoorCode({ door, onRenew, onClose }) {
  const [copied, setCopied] = useState(false);
  const [busy, setBusy] = useState(false);
  const [said, setSaid] = useState(null);

  const copy = () => navigator.clipboard?.writeText(door.link).then(() => setCopied(true), () => {});
  const renew = () => {
    setBusy(true);
    setCopied(false);
    onRenew().then(() => setSaid(t('new_link_made')), (error) => setSaid(error.message || translate('yiggle_hive.admin.request_failed'))).then(() => setBusy(false));
  };

  return h(Dialog, { open: true, title: `${t('code')}: ${door.name}`, cancelText: t('close'), describedByContent: false, onCancel: onClose },
    h('div', { className: styles.stack },
      said !== null && h(Note, { tone: 'info' }, said),
      h('p', { className: styles.text }, t('code_text')),
      h('img', { className: styles.code, src: door.picture, alt: '' }),
      h('p', { className: styles.presses },
        h(Button, { small: true, icon: copied ? 'check' : 'copy', onClick: copy }, copied ? t('copied') : t('copy')),
        h(Button, { small: true, href: door.link, target: '_blank', rel: 'noopener' }, t('here'))),
      h('div', null,
        h(Button, { small: true, variant: 'ghost', disabled: busy, onClick: renew }, t('new_link')),
        h('p', { className: styles.sub }, t('new_link_text')))));
}
