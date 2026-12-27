import React from 'react';
import { observer } from 'mobx-react';
import { Icon } from 'sulu-admin-bundle/components';
import { VisuallyHidden } from '../../shared/ui';
import { stepDragProps, stepDropKind } from './builderDrag';
import { focusId, itemKey } from './builderFocus';
import { grip, plus, stepName, t, tabId } from './builderParts';
import { fieldsOf } from './builderState';
import { stepConditionIcon } from './builderText';
import classes from './builder.scss';

const h = React.createElement;
const HEADING_ID = 'hive-builder-steps';

const StepTab = observer(function StepTab({ store, builder, problems, step, index, statuses }) {
  const selected = index === builder.selectedStep;
  const title = stepName(step);
  const key = itemKey(step, index);
  const condition = stepConditionIcon(statuses.of(index), store.locale);
  const error = store.stepHasError(index, problems)
    ? h('span', { role: 'img', 'aria-label': t('step_has_errors'), title: t('step_has_errors'), className: `${classes.routeMark} ${classes.routeMarkBad}` }, h(Icon, { name: 'su-exclamation-triangle' }))
    : null;

  return h('li', { role: 'presentation', className: classes.routeItem, 'data-drop': stepDropKind(store, index), ...stepDragProps(store, index) },
    h('button', {
      type: 'button',
      role: 'tab',
      id: tabId(key),
      'aria-selected': selected,
      'aria-controls': selected ? 'hive-builder-step-panel' : undefined,
      tabIndex: selected ? 0 : -1,
      'data-hive-focus': focusId('step', key),
      title,
      className: classes.routeStep,
      onClick: () => store.steps.select(index),
    },
    store.readOnly ? null : grip(classes.routeGrip),
    h('span', { className: classes.routeNumber }, index + 1),
    h('span', { className: classes.routeText },
      h('span', { className: classes.routeTitle }, title),
      h('span', { className: classes.routeCount }, t('step_field_count', { count: fieldsOf(step).length }))),
    condition || error ? h('span', { className: classes.routeMarks }, condition, error) : null));
});

/** The steps as WAI-ARIA tabs, in the order the visitor walks them. */
function StepTabs({ store, builder, problems }) {
  const { statuses } = store.analysisOf(builder.steps);

  return h('div', { className: classes.route },
    h(VisuallyHidden, { as: 'h3', id: HEADING_ID }, t('steps')),
    h('ol', { role: 'tablist', 'aria-labelledby': HEADING_ID, className: classes.routeSteps, onKeyDown: store.steps.tabKeyDown },
      builder.steps.map((step, index) => h(StepTab, { key: itemKey(step, index), store, builder, problems, step, index, statuses }))),
    store.readOnly ? null : h('div', { className: classes.routeAdd },
      h('button', { type: 'button', className: `${classes.add} ${classes.addStep}`, 'data-hive-focus': 'add-step', onClick: store.steps.add }, plus(), t('add_step'))),
  );
}

export default observer(StepTabs);
