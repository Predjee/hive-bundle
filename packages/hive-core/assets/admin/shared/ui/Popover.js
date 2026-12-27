import React, { useEffect, useRef, useState } from 'react';
import Button from './Button';
import { classNames, isOutside, menuFocusIndex } from './components';
import { useShownOnOpen } from './inView';
import styles from './Popover.scss';

const h = React.createElement;

const FOCUSABLE = 'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])';

let lastId = 0;

function usePopoverIds() {
  const ids = useRef(null);
  if (ids.current === null) {
    lastId += 1;
    ids.current = { panel: `yh-popover-${lastId}`, title: `yh-popover-${lastId}-title` };
  }

  return ids.current;
}

/** Focuses the first control once open, and closes on a pointer down outside the panel and its button. */
function useOpenPanel(open, setOpen, panel, trigger) {
  useEffect(() => {
    if (!open) {
      return undefined;
    }

    (panel.current?.querySelector(FOCUSABLE) ?? panel.current)?.focus();
    const onPointerDown = (event) => {
      if (isOutside(event.target, [panel.current, trigger.current])) {
        setOpen(false);
      }
    };
    document.addEventListener('pointerdown', onPointerDown);

    return () => document.removeEventListener('pointerdown', onPointerDown);
  }, [open]);
}

/** Escape closes; in a menu the arrow keys, Home and End move between the actions. */
function keyHandler(open, menu, panel, close) {
  return (event) => {
    if (!open) {
      return;
    }
    if (event.key === 'Escape') {
      event.stopPropagation();
      close();

      return;
    }
    if (!menu) {
      return;
    }
    const items = Array.from(panel.current?.querySelectorAll('button:not(:disabled)') ?? []);
    const next = menuFocusIndex(event.key, items.indexOf(document.activeElement), items.length);
    if (next !== null) {
      event.preventDefault();
      items[next].focus();
    }
  };
}

function PopoverPanel({ panelRef, ids, label, title, menu, wide, align, children }) {
  useShownOnOpen(panelRef);

  return h('div', {
    ref: panelRef,
    id: ids.panel,
    role: 'dialog',
    'aria-labelledby': title ? ids.title : undefined,
    'aria-label': title ? undefined : label,
    tabIndex: -1,
    className: classNames(styles.popover, align === 'end' && styles.end, menu && styles.menuPopover, wide && styles.wide),
  },
  title ? h('h3', { id: ids.title, className: styles.title }, title) : null,
  h(menu ? 'div' : React.Fragment, menu ? { className: styles.menu } : null, children));
}

/**
 * Escape closes it and returns focus to the button; a click outside closes it and leaves focus where the editor
 * clicked. `children` may be a function that receives `close`. A `menu` popover is a list of actions; the arrow keys,
 * Home and End move through it; `wide` makes room for a panel of filters.
 */
export default function Popover({
  label, title, icon, variant = 'secondary', small = true, iconOnly = false, menu = false, wide = false, align = 'start', children,
}) {
  const [open, setOpen] = useState(false);
  const trigger = useRef(null);
  const panel = useRef(null);
  const ids = usePopoverIds();
  const close = (returnFocus = true) => {
    setOpen(false);
    if (returnFocus) {
      trigger.current?.focus();
    }
  };
  useOpenPanel(open, setOpen, panel, trigger);

  return h('div', { className: styles.anchor, onKeyDown: keyHandler(open, menu, panel, close) },
    h(Button, {
      ref: trigger,
      variant,
      small,
      icon,
      iconOnly,
      'aria-expanded': open ? 'true' : 'false',
      'aria-controls': open ? ids.panel : undefined,
      onClick: () => setOpen(!open),
    }, label),
    open
      ? h(PopoverPanel, { panelRef: panel, ids, label, title, menu, wide, align }, typeof children === 'function' ? children({ close }) : children)
      : null);
}
