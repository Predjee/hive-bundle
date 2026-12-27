/**
 * How the catalogue's pages follow the visitor: typing waits a moment, a choice answers at once, and focus comes back
 * to the control or link the visitor used once its part is drawn again.
 */
export const TYPING_DELAY_MS = 300;

/**
 * Whether a change answers at once or after the visitor stopped typing. A form that changes something, such as *Add to
 * cart*, waits for its button.
 *
 * @param {Element|null} control
 * @returns {'now'|'later'|'none'}
 */
export function timingOf(control) {
  if (!control || !('type' in control) || control.form?.method === 'post') {
    return 'none';
  }
  if (control.type === 'checkbox' || control.type === 'radio' || control.tagName === 'SELECT') {
    return 'now';
  }

  return ['search', 'text', 'number', 'range'].includes(control.type) ? 'later' : 'none';
}

/**
 * A key to find the same control after the list is drawn again: its name, and its value for a checkbox; a link
 * names its own in `data-focus-key`.
 *
 * @param {Element|null} control
 * @returns {string|null}
 */
export function focusKeyOf(control) {
  if (control?.dataset?.focusKey) {
    return control.dataset.focusKey;
  }
  if (!control || typeof control.name !== 'string' || control.name === '') {
    return null;
  }

  return control.type === 'checkbox' || control.type === 'radio' ? `${control.name}=${control.value}` : control.name;
}

/**
 * The control with that key in the drawn list.
 *
 * @param {ParentNode} root
 * @param {string|null} key
 * @returns {HTMLElement|null}
 */
export function controlFor(root, key) {
  if (key === null) {
    return null;
  }
  const controls = Array.from(root.querySelectorAll('input, select, textarea, [data-focus-key]'));

  return controls.find((control) => focusKeyOf(control) === key) ?? null;
}
