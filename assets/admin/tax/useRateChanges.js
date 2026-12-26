import { useState } from 'react';
import { interfaceDate } from '../shared/interfaceLocale';
import { addRate, removeRate } from './taxRateRequests';
import { categoryLabel, t } from './taxRateText';

/** Adding and removing a rate, with the error, the status line and the rate waiting to be removed. */
export default function useRateChanges({ change, mounted }) {
  const [error, setError] = useState(null);
  const [status, setStatus] = useState('');
  const [adding, setAdding] = useState(false);
  const [removing, setRemoving] = useState(null);

  // Resolves whether the rate was added.
  const add = (rate) => {
    if (adding) {
      return Promise.resolve(false);
    }
    setAdding(true);
    setError(null);

    return change(addRate(rate))
      .then((applied) => {
        if (applied) {
          setStatus(t('added', { category: categoryLabel(rate.category), rate: rate.rate, date: interfaceDate(rate.validFrom) }));
        }

        return applied;
      })
      .catch((exception) => {
        setError({ property: exception.property ?? null, message: exception.message });

        return false;
      })
      .finally(() => mounted.current && setAdding(false));
  };

  const remove = () => change(removeRate(removing.rate.id)).then((applied) => {
    if (applied) {
      setStatus(t('removed', { category: categoryLabel(removing.category), rate: removing.rate.rate }));
      setRemoving(null);
    }
  });

  return { error, setError, status, setStatus, adding, removing, setRemoving, add, remove };
}
