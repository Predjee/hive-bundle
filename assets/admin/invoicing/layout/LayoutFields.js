import React from 'react';
import { Select, Switch, TextArea, TextInput } from '../../shared/ui';
import { serverLabel, t } from './editorText';
import { textIn, withText } from './invoiceLayoutState';

const h = React.createElement;

export function Field({ id, label, help, error, children }) {
  return h('div', { className: 'yh-il-field' },
    h('label', { className: 'yh-il-field__label', htmlFor: id }, label),
    children,
    error ? h('p', { className: 'yh-il-field__error', role: 'alert' }, error) : null,
    help && !error ? h('p', { className: 'yh-il-field__help' }, help) : null);
}

/** One input per language; the language code shows only when there is more than one. */
export function LocalizedTextField({ id, label, help, error, value, locales, multiline, readOnly, onChange }) {
  const input = multiline ? TextArea : TextInput;

  return h('fieldset', { className: 'yh-il-field' },
    h('legend', { className: 'yh-il-field__label' }, label),
    locales.map((locale) => {
      const inputId = `${id}-${locale}`;

      return h('div', { key: locale, className: 'yh-il-field' },
        locales.length > 1 ? h('label', { className: 'yh-il-field__help', htmlFor: inputId }, t('in_language', { language: locale.toUpperCase() })) : null,
        h(input, {
          id: inputId,
          className: multiline ? 'yh-il-textarea' : undefined,
          value: textIn(value, locale, locales[0]),
          readOnly,
          'aria-label': locales.length > 1 ? undefined : label,
          'aria-invalid': error ? 'true' : undefined,
          onChange: (event) => onChange(withText(value, locale, locales[0], event.target.value)),
        }));
    }),
    error ? h('p', { className: 'yh-il-field__error', role: 'alert' }, error) : null,
    help && !error ? h('p', { className: 'yh-il-field__help' }, help) : null);
}

/** A block setting as the block describes it: a choice, a switch or a text per language. */
export function BlockSettingField({ setting, value, locales, readOnly, error, onChange }) {
  const id = `yh-il-setting-${setting.name}`;
  const label = serverLabel(setting.label) || setting.name;

  switch (setting.type) {
    case 'choice':
      return h(Field, { id, label, error },
        h(Select, {
          id,
          value: value ?? setting.default,
          disabled: readOnly,
          invalid: Boolean(error),
          items: setting.choices.map((choice) => ({ value: choice.value, label: serverLabel(choice.label) })),
          onChange,
        }));
    case 'switch':
      return h('div', { className: 'yh-il-field' },
        h('div', { className: 'yh-il-switch' },
          h(Switch, { id, checked: Boolean(value ?? setting.default), disabled: readOnly, labelId: `${id}-label`, onChange }),
          h('span', { id: `${id}-label`, className: 'yh-il-field__label' }, label)),
        error ? h('p', { className: 'yh-il-field__error', role: 'alert' }, error) : null);
    default:
      return h(LocalizedTextField, { id, label, error, value, locales, multiline: setting.type === 'long_text', readOnly, onChange });
  }
}
