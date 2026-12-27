import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { getJson } from '../shared/request';
import { Dialog, SearchField } from '../shared/ui';
import styles from './ContactPicker.scss';
import { canSearch, choicesOf, peopleEndpoint } from './people';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.crm.choose.${key}`);

const SEARCH_DELAY_MS = 250;

/** The answer to the last thing typed; null while there is nothing to show yet. */
function usePeople(term, exceptId) {
  const [people, setPeople] = useState(null);
  useEffect(() => {
    if (!canSearch(term)) {
      setPeople(null);

      return undefined;
    }
    let current = true;
    const timer = setTimeout(() => getJson(peopleEndpoint(term)).then(
      (data) => current && setPeople(choicesOf(data, exceptId)),
      () => current && setPeople([]),
    ), SEARCH_DELAY_MS);

    return () => {
      current = false;
      clearTimeout(timer);
    };
  }, [term, exceptId]);

  return people;
}

/** Finds one contact and hands it to `onChoose(person)`, which answers with a promise. */
export default function ContactPicker({ title, text = null, confirmText, exceptId = null, onChoose, onClose }) {
  const [term, setTerm] = useState('');
  const [chosen, setChosen] = useState(null);
  const [state, setState] = useState({ busy: false, error: null });
  const people = usePeople(term, exceptId);
  const confirm = () => {
    setState({ busy: true, error: null });
    onChoose(chosen).catch((error) => setState({ busy: false, error: error.message || t('failed') }));
  };

  return h(Dialog, {
    open: true,
    title,
    cancelText: t('cancel'),
    confirmText,
    confirmDisabled: chosen === null,
    confirmLoading: state.busy,
    onCancel: onClose,
    onConfirm: confirm,
    describedByContent: false,
  },
  text ? h('p', { className: styles.text }, text) : null,
  h(SearchField, { id: 'hive-contact-search', label: t('search'), value: term, autoFocus: true, onChange: (value) => { setTerm(value); setChosen(null); } }),
  h('div', { className: styles.results, 'aria-live': 'polite' },
    people === null ? h('p', { className: styles.hint }, t('type')) : null,
    people?.length === 0 ? h('p', { className: styles.hint }, t('nothing')) : null,
    people?.length > 0
      ? h('fieldset', { className: styles.list },
        h('legend', { className: styles.legend }, t('results')),
        ...people.map((person) => h('label', { key: person.id, className: styles.person },
          h('input', { type: 'radio', name: 'hive-contact', value: person.id, checked: chosen?.id === person.id, onChange: () => setChosen(person) }),
          h('span', null, h('strong', null, person.name), person.email && person.email !== person.name ? h('span', { className: styles.email }, person.email) : null))))
      : null),
  state.error ? h('p', { role: 'alert', className: styles.error }, state.error) : null);
}
