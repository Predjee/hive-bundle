import React from 'react';
import { observer } from 'mobx-react';
import { focusId, itemKey } from './builderFocus';
import { icon, iconButton, stepName, t } from './builderParts';
import { canRemoveStep, selectedStep } from './builderState';
import { conditionBadges } from './builderText';
import classes from './builder.scss';

const h = React.createElement;

/** Opens the step's own settings; moves and deletes the step. */
function StepHeader({ store, builder }) {
  const index = builder.selectedStep;
  const step = selectedStep(builder);
  const count = builder.steps.length;
  const title = stepName(step);
  const key = itemKey(step, index);
  const selected = builder.selectedField === null;
  const removable = canRemoveStep(builder);

  return h('div', { className: classes.stepHead, 'data-selected': selected ? '' : undefined },
    h('button', {
      type: 'button',
      'aria-current': selected ? 'true' : undefined,
      'data-hive-focus': focusId('step-header', key),
      title,
      onClick: () => store.steps.select(index),
      className: classes.stepHeadButton,
    },
    h('span', { className: classes.stepHeadEyebrow }, t('step_of', { number: index + 1, count })),
    h('span', { className: classes.stepHeadTitle }, title),
    h('span', { className: classes.stepHeadHint }, icon('su-cog'), t('step_settings')),
    conditionBadges(store.analysisOf(builder.steps).statuses.of(index), store.locale)),
    store.readOnly ? null : h('span', { className: classes.actions },
      iconButton('chevronLeft', t('move_left', { title }), () => store.steps.move(index, index - 1, 'up'), index === 0, focusId('step-up', key)),
      iconButton('chevronRight', t('move_right', { title }), () => store.steps.move(index, index + 1, 'down'), index === count - 1, focusId('step-down', key)),
      iconButton('trash', removable ? t('delete_step', { title }) : t('last_step'), () => store.steps.requestDelete(index), !removable, focusId('step-delete', key))),
  );
}

export default observer(StepHeader);
