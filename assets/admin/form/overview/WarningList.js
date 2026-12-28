import React from 'react';
import { routeRegistry } from 'sulu-admin-bundle/services/Router';
import { translate } from 'sulu-admin-bundle/utils';
import { requestOpen } from '../../shared/sectionRequest';
import { Button, Icon } from '../../shared/ui';
import classes from './FormOverview.scss';

const h = React.createElement;

// A tab the user may not open (e.g. *Payment* without payment rights) has no view, so it gets no link.
export const isReachable = (view) => view !== null && Object.prototype.hasOwnProperty.call(routeRegistry.getAll(), view);

/** What needs attention in a form, each with a button to where it is solved. */
export default function WarningList({ warnings, formId, router }) {
  const open = ({ view, section, attributes }) => {
    requestOpen(section);
    router.navigate(view, attributes ?? { id: formId });
  };

  return h('ul', { className: classes.warnings }, warnings.map((warning) => {
    const text = translate(warning.key, warning.parameters);
    const fix = translate('yiggle_hive.form.overview.fix');

    return h('li', { key: `${warning.key}-${warning.section ?? ''}`, className: classes.warning },
      h(Icon, { name: 'alert' }),
      h('span', { className: classes.warningText }, text),
      isReachable(warning.view) ? h(Button, { variant: 'secondary', small: true, 'aria-label': `${fix}: ${text}`, onClick: () => open(warning) }, fix) : null);
  }));
}
