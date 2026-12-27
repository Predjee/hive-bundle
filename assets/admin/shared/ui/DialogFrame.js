import React, { useEffect, useRef } from 'react';
import ReactDOM from 'react-dom';
import { nextFocusIndex } from './consequenceDialogState';
import styles from './DialogFrame.scss';

const h = React.createElement;

const SIZES = ['small', 'large'];

// Of a radio group only the checked radio takes Tab; the arrow keys move inside the group, as in any form.
const FOCUSABLE = [
  'a[href]',
  'button:not([disabled])',
  'select:not([disabled])',
  'textarea:not([disabled])',
  'input:not([disabled]):not([type="radio"]):not([type="hidden"])',
  'input[type="radio"]:checked:not([disabled])',
  '[tabindex]:not([tabindex="-1"])',
].join(', ');

export const focusableIn = (element) => [...element.querySelectorAll(FOCUSABLE)];

/** `initialFocus` picks the element focused on open. */
export default function DialogFrame({ labelledBy, describedBy, busy = false, size = 'small', initialFocus, onEscape, dialogRef, children }) {
  const ownRef = useRef(null);
  const frameRef = dialogRef ?? ownRef;
  const initialFocusRef = useRef(initialFocus);
  initialFocusRef.current = initialFocus;

  useEffect(() => {
    const previous = document.activeElement;
    const target = initialFocusRef.current?.(frameRef.current) ?? frameRef.current;
    target?.focus();

    return () => {
      if (previous instanceof HTMLElement && previous.isConnected) {
        previous.focus();
      }
    };
  }, []);

  const handleKeyDown = (event) => {
    if (event.key === 'Escape') {
      event.preventDefault();
      event.stopPropagation();
      onEscape();
    } else if (event.key === 'Tab') {
      event.preventDefault();
      const focusable = focusableIn(frameRef.current);
      const next = nextFocusIndex(focusable.indexOf(document.activeElement), focusable.length, event.shiftKey);
      (next < 0 ? frameRef.current : focusable[next]).focus();
    }
  };

  return ReactDOM.createPortal(
    h('div', { className: styles.backdrop },
      h('div', {
        ref: frameRef,
        role: 'dialog',
        'aria-modal': 'true',
        'aria-labelledby': labelledBy,
        'aria-describedby': describedBy,
        'aria-busy': busy ? 'true' : undefined,
        tabIndex: -1,
        className: `${styles.dialog} ${styles[SIZES.includes(size) ? size : 'small']}`,
        onKeyDown: handleKeyDown,
      }, children)),
    document.body,
  );
}
