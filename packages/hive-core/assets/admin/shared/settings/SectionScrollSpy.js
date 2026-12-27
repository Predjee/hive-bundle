import { action, extendObservable } from 'mobx';
import { currentSection } from './documentModel';

const SCROLL_OFFSET = 120;
const USER_SCROLL_EVENTS = ['wheel', 'touchmove', 'keydown'];

function scrollParent(element) {
  for (let node = element?.parentElement; node; node = node.parentElement) {
    const { overflowY } = getComputedStyle(node);
    if (overflowY === 'auto' || overflowY === 'scroll') {
      return node;
    }
  }

  return window;
}

// Which section of a document the editor is in, from the scroll position. A section picked in the index stays current
// while the page scrolls to it, also when a short last section can never reach the top; the editor's own scrolling
// hands the index back to the spy.
export default class SectionScrollSpy {
  constructor() {
    extendObservable(this, { current: null });
  }

  attach(root) {
    if (this.target || !root) {
      return;
    }
    this.root = root;
    this.target = scrollParent(root);
    this.target.addEventListener('scroll', this.spy, { passive: true });
    USER_SCROLL_EVENTS.forEach((type) => window.addEventListener(type, this.release, { capture: true, passive: true }));
    this.spy();
  }

  detach() {
    this.target?.removeEventListener('scroll', this.spy);
    USER_SCROLL_EVENTS.forEach((type) => window.removeEventListener(type, this.release, true));
  }

  release = () => {
    this.pinned = null;
  };

  spy = action(() => {
    const { target, root } = this;
    if (!target || !root || this.pinned) {
      return;
    }
    const tops = [...root.querySelectorAll('[data-settings-section]')]
      .map((section) => ({ id: section.id, top: section.getBoundingClientRect().top }));
    const atBottom = target === window
      ? window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2
      : target.scrollTop + target.clientHeight >= target.scrollHeight - 2;
    const viewportTop = target === window ? 0 : target.getBoundingClientRect().top;
    this.current = currentSection(tops.map(({ id, top }) => ({ id, top: top - viewportTop })), SCROLL_OFFSET, atBottom);
  });

  jumpTo = action((id) => {
    const section = document.getElementById(id);
    if (!section) {
      return;
    }
    this.pinned = id;
    this.current = id;
    const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    section.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' });
    section.querySelector('h2')?.focus({ preventScroll: true });
  });
}
