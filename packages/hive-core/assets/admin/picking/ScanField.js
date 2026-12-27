import React, { useEffect, useRef, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, FieldLabel, TextInput, classNames } from '../shared/ui';
import styles from './Picking.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.picking.scan.${key}`);

/** A scanner types the code and presses Enter, so the field keeps the focus; a hand can do the same. */
export default function ScanField({ busy, heard, onScan }) {
  const [code, setCode] = useState('');
  const input = useRef(null);
  useEffect(() => {
    // On a phone the keyboard would cover the list.
    if (!busy && window.matchMedia('(pointer: fine)').matches) {
      input.current?.focus();
    }
  }, [busy]);

  const submit = (event) => {
    event.preventDefault();
    if (code.trim() !== '' && !busy) {
      onScan(code.trim());
      setCode('');
    }
  };

  return h('form', { className: styles.scan, onSubmit: submit },
    h(FieldLabel, { htmlFor: 'hive-picking-scan' }, t('label')),
    h('div', { className: styles.scanRow },
      h(TextInput, { id: 'hive-picking-scan', ref: input, value: code, autoComplete: 'off', placeholder: t('placeholder'), onChange: (event) => setCode(event.target.value) }),
      h(Button, { type: 'submit', disabled: busy }, t('submit'))),
    h('p', { role: 'status', className: classNames(styles.heard, heard && (heard.isGood ? styles.good : styles.bad)) }, heard?.text ?? ''));
}
