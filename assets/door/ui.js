import { useEffect, useRef } from './vendor/hooks.js';
import { h } from './vendor/preact.js';

const ICONS = {
  check: 'm5 12 5 5 9-10',
  x: 'M6 6l12 12M18 6 6 18',
  camera: 'M4 8h3l2-3h6l2 3h3v11H4zM8.500 13a3.500 3.500 0 1 0 7 0 3.500 3.500 0 1 0-7 0',
};

export const Icon = ({ name, size = 20 }) => h('svg', { width: size, height: size, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, h('path', { d: ICONS[name] }));

export const Button = ({ tone = '', small = false, icon = null, children, ...rest }) => h('button', { type: 'button', class: ['button', tone, small ? 'small' : ''].filter(Boolean).join(' '), ...rest }, icon !== null && h(Icon, { name: icon }), children);

export const Note = ({ children }) => h('p', { class: 'note', role: 'status' }, children);

/** One of a few, each a press away. */
export const Choices = ({ name, legend, value, choices, onChange, hidesLegend = false }) => h('fieldset', { class: 'choices' },
  h('legend', { class: hidesLegend ? 'unseen' : '' }, legend),
  choices.map((choice) => h('label', { key: choice.value, class: 'choice' },
    h('input', { type: 'radio', name, value: choice.value, checked: choice.value === value, onChange: () => onChange(choice.value) }),
    h('span', null, choice.label))));

export const Field = ({ id, label, hint = null, children }) => h('div', { class: 'field' }, h('label', { for: id }, label), children, hint !== null && h('p', { class: 'sub' }, hint));

export const Select = ({ items, value, onChange, ...rest }) => h('select', { value: value ?? '', onChange: ({ target }) => onChange(target.value), ...rest }, items.map((item) => h('option', { key: item.value, value: item.value, disabled: item.disabled, selected: item.value === value }, item.label)));

export const Tick = ({ id, label, checked, onChange }) => h('label', { class: 'tick', for: id }, h('input', { id, type: 'checkbox', checked, onChange: ({ target }) => onChange(target.checked) }), label);

/** Over the page, until it is closed. The browser keeps the focus in it. */
export function Sheet({ title, isTall = false, onClose, children }) {
  const dialog = useRef(null);
  const closed = useRef(onClose);
  closed.current = onClose;
  useEffect(() => {
    const element = dialog.current;
    element.showModal();

    return () => element.close();
  }, []);

  return h('dialog', { ref: dialog, class: isTall ? 'tall' : '', 'aria-labelledby': 'door-sheet', onCancel: (event) => {
    event.preventDefault();
    closed.current();
  } }, h('h2', { id: 'door-sheet' }, title), children);
}
