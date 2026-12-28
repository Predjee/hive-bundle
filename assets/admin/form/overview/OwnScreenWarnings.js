import React, { useCallback, useEffect, useState } from 'react';
import { onSaveResult } from '../../shared/saveErrors';
import WarningList from './WarningList';
import { isOwnScreen, ownScreenWarnings } from './overviewModel';
import { loadOverview } from './overviewRequest';
import classes from './FormOverview.scss';

const h = React.createElement;

/** On a form without an *Overview* tab, such as the checkout: what keeps it from working well, asked again after every save. */
export default function OwnScreenWarnings({ formInspector, router }) {
  const [data, setData] = useState(null);
  const formId = formInspector?.id;
  const shown = Boolean(formId) && isOwnScreen(router?.route?.name);
  // The builder below works without it, so a failure is not worth a message.
  const load = useCallback(() => {
    if (shown) {
      loadOverview(formId).then(setData).catch(() => {});
    }
  }, [shown, formId]);

  useEffect(() => {
    load();

    return onSaveResult(formInspector?.formStore, load);
  }, [load, formInspector]);

  const warnings = shown ? ownScreenWarnings(data, router.route.name) : [];

  return warnings.length > 0 ? h('div', { className: classes.aboveSteps }, h(WarningList, { warnings, formId, router })) : null;
}
