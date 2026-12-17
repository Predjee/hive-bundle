import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import Icon from './Icon';
import VisuallyHidden from './VisuallyHidden';
import styles from './CopyChip.scss';

const h = React.createElement;

const CONFIRM_MS = 2000;

export default function CopyChip({ text }) {
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    if (!copied) {
      return undefined;
    }
    const timer = setTimeout(() => setCopied(false), CONFIRM_MS);

    return () => clearTimeout(timer);
  }, [copied]);

  const copy = () => {
    navigator.clipboard?.writeText(text).then(() => setCopied(true), () => {});
  };

  return h('span', { className: styles.copy },
    h('span', null, text),
    h('button', { type: 'button', className: styles.button, 'aria-label': translate('yiggle_hive.ui.copy', { value: text }), onClick: copy },
      h(Icon, { name: copied ? 'check' : 'copy', size: 14 })),
    h(VisuallyHidden, { role: 'status' }, copied ? translate('yiggle_hive.ui.copied') : ''));
}
