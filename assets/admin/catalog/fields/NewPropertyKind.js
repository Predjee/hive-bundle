import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Note, PillChoices } from '../../shared/ui';
import { createProperty, loadPropertyKinds } from './createRequests';
import styles from './Fields.scss';

const h = React.createElement;

/** The kinds editors reach for most come first; kinds a host adds follow in their own order. */
const COMMON_FIRST = ['text', 'long_text', 'rich_text', 'whole_number', 'decimal', 'measurement', 'yes_no', 'choice', 'choices', 'date', 'range', 'media', 'link', 'page', 'product'];

const rank = (kind) => {
  const index = COMMON_FIRST.indexOf(kind.value);

  return index === -1 ? COMMON_FIRST.length : index;
};
const t = (key, parameters) => translate(`yiggle_hive.catalog.create.${key}`, parameters);

/**
 * Under a property being made where it is chosen: what it holds, which cannot change once it is made. `onDone` gets
 * the new `{value, label}`, or nothing when the editor cancels.
 */
export default function NewPropertyKind({ text, locale, onDone }) {
  const [kinds, setKinds] = useState([]);
  const [kind, setKind] = useState('text');
  const [failure, setFailure] = useState(null);
  const [busy, setBusy] = useState(false);
  useEffect(() => {
    loadPropertyKinds(locale)
      .then((loaded) => setKinds(loaded.map((one) => ({ value: one.value, label: translate(one.labelKey) })).sort((a, b) => rank(a) - rank(b))))
      .catch(() => {});
  }, [locale]);
  const make = () => {
    setBusy(true);
    setFailure(null);
    createProperty(text, kind, locale).then(onDone).catch((error) => {
      setFailure(error.message || t('failed'));
      setBusy(false);
    });
  };

  return h('div', { className: styles.axes },
    h(PillChoices, { name: 'hive-new-property-kind', legend: t('property_kind', { text }), value: kind, choices: kinds, onChange: setKind }),
    h('div', { className: styles.actions },
      h(Button, { variant: 'primary', small: true, loading: busy, disabled: busy || kinds.length === 0, onClick: make }, t('property_create')),
      h(Button, { small: true, disabled: busy, onClick: () => onDone(null) }, t('property_cancel'))),
    failure ? h(Note, { tone: 'attention' }, failure) : null);
}
