import { useEffect } from 'react';

const BREATHING_SPACE = 16;
const ROOM = 'scroll-padding-bottom';

/** The nearest ancestor that scrolls, or the document when nothing in between does. */
export function scrollerOf(element, styleOf = (node) => window.getComputedStyle(node)) {
  for (let node = element?.parentElement; node; node = node.parentElement) {
    if (/auto|scroll|overlay/.test(styleOf(node).overflowY)) {
      return node;
    }
  }

  return document.scrollingElement;
}

/** For a panel that opens in the page: scrolls just far enough to show it, or its start when it is taller than the screen. */
export function useShownOnOpen(panel) {
  useEffect(() => {
    panel.current?.scrollIntoView({ block: 'nearest' });
  }, []);
}

/**
 * For a bar that stays at the bottom while the page scrolls below it: whatever the browser scrolls to, a focused field
 * included, ends up above the bar.
 */
export function useRoomAbove(bar) {
  useEffect(() => {
    const scroller = scrollerOf(bar.current);
    if (!scroller) {
      return undefined;
    }

    scroller.style.setProperty(ROOM, `${bar.current.offsetHeight + 2 * BREATHING_SPACE}px`);

    return () => scroller.style.removeProperty(ROOM);
  }, []);
}
