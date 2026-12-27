import { useCallback, useEffect, useRef, useState } from 'react';
import { loadRates } from './taxRateRequests';
import { ratesOf } from './taxRates';

/**
 * The shop's rates, read again once the surrounding form has saved, since they follow the stored country. `change`
 * runs a request and shows the rates it answers with; it resolves whether the field was still there to show them.
 */
export default function useTaxRates(saving) {
  const [data, setData] = useState(null);
  const [failed, setFailed] = useState(false);
  const mounted = useRef(true);

  const load = useCallback(() => loadRates()
    .then((loaded) => {
      if (mounted.current) {
        setData(ratesOf(loaded));
        setFailed(false);
      }
    })
    .catch(() => {
      if (mounted.current) {
        setFailed(true);
      }
    }), []);

  useEffect(() => {
    mounted.current = true;
    load();

    return () => {
      mounted.current = false;
    };
  }, [load]);

  const wasSaving = useRef(saving);
  useEffect(() => {
    if (wasSaving.current && !saving) {
      load();
    }
    wasSaving.current = saving;
  }, [saving, load]);

  const change = useCallback((pending) => pending
    .then((saved) => {
      if (!mounted.current) {
        return false;
      }
      setData(ratesOf(saved));

      return true;
    })
    .catch((exception) => {
      if (mounted.current) {
        throw exception;
      }

      return false;
    }), []);

  return { data, failed, change, mounted };
}
