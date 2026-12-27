import React, { useRef, useState } from 'react';
import Button from './Button';
import styles from './FilePicker.scss';

const h = React.createElement;

/**
 * A button that opens the browser's file dialog, with the chosen file's name beside it in the admin's language, not
 * the browser's. `onChoose(file)` runs as soon as a file is chosen; the same file can be chosen again.
 */
export default function FilePicker({ id, accept, label, noneText, variant = 'primary', disabled = false, onChoose }) {
  const input = useRef(null);
  const [name, setName] = useState(null);
  const choose = (event) => {
    const file = event.target.files?.[0] ?? null;
    event.target.value = '';
    if (file) {
      setName(file.name);
      onChoose(file);
    }
  };

  return h('div', { className: styles.picker },
    h('input', { id, ref: input, type: 'file', accept, className: styles.input, tabIndex: -1, 'aria-hidden': 'true', onChange: choose }),
    h(Button, { variant, disabled, 'aria-describedby': `${id}-name`, onClick: () => input.current?.click() }, label),
    h('span', { id: `${id}-name`, className: styles.name, 'aria-live': 'polite' }, name ?? noneText));
}
