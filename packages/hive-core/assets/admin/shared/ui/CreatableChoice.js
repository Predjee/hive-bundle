import React, { useEffect, useRef, useState } from 'react';
import Icon from './Icon';
import { classNames } from './components';
import { chosenOf, itemsFor, labelOf, withChosen, withoutChosen } from './creatableChoiceState';
import styles from './CreatableChoice.scss';

const h = React.createElement;

function ChosenChips({ id, options, chosen, disabled, removeText, onRemove }) {
  return chosen.length === 0 ? null : h('ul', { className: styles.chips, 'aria-label': removeText.list },
    chosen.map((value, index) => h('li', { key: value, className: classNames(styles.chip, disabled && styles.fixed) },
      h('span', null, labelOf(options, value)),
      disabled ? null : h('button', {
        type: 'button',
        id: `${id}-remove-${index}`,
        className: styles.remove,
        'aria-label': removeText.one(labelOf(options, value)),
        'aria-describedby': id,
        onClick: () => onRemove(value),
      }, h(Icon, { name: 'x', size: 14 })))));
}

function ItemList({ id, items, active, texts, onPick }) {
  return h('ul', { id: `${id}-list`, role: 'listbox', className: styles.list },
    items.length === 0 ? h('li', { className: styles.none, role: 'presentation' }, texts.none) : null,
    items.map((item, index) => h('li', {
      key: item.kind === 'create' ? `create-${item.text}` : item.option.value,
      id: `${id}-item-${index}`,
      role: 'option',
      'aria-selected': index === active ? 'true' : 'false',
      className: classNames(styles.item, item.kind === 'create' && styles.create),
      onMouseDown: (event) => event.preventDefault(),
      onClick: () => onPick(item),
    }, item.kind === 'create' ? h(React.Fragment, null, h(Icon, { name: 'plus', size: 16 }), texts.create(item.text)) : item.option.label)));
}

function useCombobox(items, onPick) {
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(0);
  const onKeyDown = (event) => {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      setOpen(true);
      setActive((current) => Math.min(items.length - 1, Math.max(0, current + (event.key === 'ArrowDown' ? 1 : -1))));
    } else if (event.key === 'Enter' && open && items[active]) {
      event.preventDefault();
      onPick(items[active]);
    } else if (event.key === 'Escape' && open) {
      event.preventDefault();
      event.stopPropagation();
      setOpen(false);
    }
  };

  return { open, setOpen, active: Math.min(active, Math.max(0, items.length - 1)), setActive, onKeyDown };
}

function ComboInput({ id, label, text, placeholder, busy, items, combobox, onKeyDown, onText }) {
  return h('input', {
    id,
    type: 'text',
    role: 'combobox',
    className: styles.input,
    value: text,
    placeholder,
    autoComplete: 'off',
    'aria-label': label,
    'aria-expanded': combobox.open ? 'true' : 'false',
    'aria-controls': `${id}-list`,
    'aria-autocomplete': 'list',
    'aria-busy': busy ? 'true' : undefined,
    'aria-activedescendant': combobox.open && items[combobox.active] ? `${id}-item-${combobox.active}` : undefined,
    onChange: (event) => {
      onText(event.target.value);
      combobox.setOpen(true);
      combobox.setActive(0);
    },
    onFocus: () => combobox.setOpen(true),
    onBlur: () => combobox.setOpen(false),
    onKeyDown,
  });
}

/**
 * Choose one or several of `options` by typing, or create one that is missing (*New "…"*) when `onCreate` is given:
 * it resolves to the new `{value, label}`, which is then chosen, or to nothing when the editor cancelled. A combobox: arrow keys move, Enter picks, Escape
 * closes, Backspace on an empty text takes the last choice away. A single choice, once made, shows only itself with
 * its remove button, so the field does not look as if it took another; removing it brings the text field back.
 */
export default function CreatableChoice({ id, label, options, value, multiple = false, disabled = false, placeholder, texts, onChange, onCreate = null }) {
  const [text, setText] = useState('');
  const [busy, setBusy] = useState(false);
  const [failure, setFailure] = useState(null);
  const refocus = useRef(false);
  const chosen = chosenOf(value);
  const asksText = multiple || chosen.length === 0;
  useEffect(() => {
    if (refocus.current) {
      refocus.current = false;
      document.getElementById(asksText ? id : `${id}-remove-0`)?.focus();
    }
  }, [asksText]);
  const items = itemsFor(options, chosen, text, Boolean(onCreate) && !busy);
  const choose = (next) => {
    refocus.current = !multiple;
    onChange(withChosen(value, next, multiple));
    setText('');
    combobox.setActive(0);
    // One choice is made once chosen; several stay open for the next.
    if (!multiple) {
      combobox.setOpen(false);
    }
  };
  const pick = (item) => {
    if (item.kind === 'option') {
      choose(item.option.value);

      return;
    }
    setBusy(true);
    setFailure(null);
    combobox.setOpen(false);
    onCreate(item.text)
      .then((created) => created && choose(created.value))
      .catch((error) => setFailure(error?.message || texts.failed))
      .finally(() => setBusy(false));
  };
  const combobox = useCombobox(items, pick);
  const keyDown = (event) => {
    if (event.key === 'Backspace' && text === '' && chosen.length > 0) {
      onChange(withoutChosen(value, chosen[chosen.length - 1], multiple));
    }
    combobox.onKeyDown(event);
  };

  return h('div', { className: styles.choice },
    h(ChosenChips, {
      id, options, chosen, disabled, removeText: texts.remove, onRemove: (one) => {
        refocus.current = !multiple;
        onChange(withoutChosen(value, one, multiple));
      },
    }),
    disabled || !asksText ? null : h('div', { className: styles.field },
      h(ComboInput, {
        id, label, text, placeholder, busy, items, combobox, onKeyDown: keyDown, onText: setText,
      }),
      combobox.open ? h(ItemList, { id, items, active: combobox.active, texts, onPick: pick }) : null),
    failure ? h('p', { role: 'alert', className: styles.failure }, failure) : null);
}
