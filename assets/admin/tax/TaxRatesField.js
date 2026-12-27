import React, { useRef, useState } from 'react';
import { observer } from 'mobx-react';
import { Button, Note } from '../shared/ui';
import RemoveRateDialog from './RemoveRateDialog';
import TaxRateFindings from './TaxRateFindings';
import TaxRateForm from './TaxRateForm';
import TaxRateList from './TaxRateList';
import classes from './TaxRatesField.scss';
import { isoDate, rateFromFinding, suggestedRate } from './taxRates';
import { countryName, t } from './taxRateText';
import useRateChanges from './useRateChanges';
import useTaxRates from './useTaxRates';

const h = React.createElement;

/** Stores no form value: every change is its own request, logged and alerted by the server. */
function TaxRatesField({ disabled, saving, typedCountry }) {
  const rates = useTaxRates(saving);
  const changes = useRateChanges(rates);
  const [draft, setDraft] = useState({ category: 'standard', rate: '', validFrom: '' });
  const [open, setOpen] = useState(false);
  const opener = useRef(null);
  const { data } = rates;
  if (data === null) {
    return rates.failed ? h('p', { role: 'alert', className: classes.error }, t('load_error')) : null;
  }
  const editable = data.canEdit && !disabled;

  const openForm = () => {
    setDraft({ category: draft.category, rate: suggestedRate(data.types, draft.category), validFrom: isoDate(new Date()) });
    changes.setError(null);
    changes.setStatus('');
    setOpen(true);
  };
  // Focus goes back to the button that opened the form, so keyboard users keep their place.
  const closeForm = () => {
    setOpen(false);
    changes.setError(null);
    window.setTimeout(() => opener.current?.focus(), 0);
  };

  return h('div', { role: 'group', 'aria-labelledby': 'hive-tax-rates-title', className: classes.root },
    h('div', null,
      h('h4', { id: 'hive-tax-rates-title', className: classes.heading }, t('title', { country: countryName(data.country) })),
      h('p', { className: classes.help }, t('info'))),
    typeof typedCountry === 'string' && typedCountry !== '' && typedCountry !== data.country
      ? h('div', { role: 'status' }, h(Note, { tone: 'attention' }, t('country_changed', { country: countryName(typedCountry) })))
      : null,
    h(TaxRateFindings, { findings: data.findings, editable, adding: changes.adding, onTakeOver: (finding) => changes.add(rateFromFinding(finding)) }),
    !open && changes.error ? h('p', { role: 'alert', className: classes.error }, changes.error.message) : null,
    h(TaxRateList, { categories: data.categories, editable, onRemove: changes.setRemoving }),
    editable && open
      ? h(TaxRateForm, {
        draft,
        types: data.types,
        error: changes.error,
        adding: changes.adding,
        onChange: setDraft,
        onInvalid: changes.setError,
        onAdd: () => changes.add(draft).then((added) => added && closeForm()),
        onClose: closeForm,
      })
      : null,
    editable && !open
      ? h('span', { className: classes.link }, h(Button, { ref: opener, small: true, icon: 'plus', onClick: openForm }, t('add')))
      : null,
    h('p', { role: 'status', 'aria-live': 'polite', className: classes.status }, changes.status),
    h(RemoveRateDialog, { removing: changes.removing, onConfirm: changes.remove, onCancel: () => changes.setRemoving(null) }));
}

// Sulu's mobx-react 5 turns an observer function into a class, where hooks fail; this shell reads the form store.
export default observer(({ disabled, formInspector }) => h(TaxRatesField, {
  disabled,
  saving: formInspector?.formStore?.saving === true,
  typedCountry: formInspector?.getValueByPath('/country'),
}));
