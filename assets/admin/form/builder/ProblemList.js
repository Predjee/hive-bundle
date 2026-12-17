import React from 'react';
import { observer } from 'mobx-react';
import { Button } from 'sulu-admin-bundle/components';
import { icon, stepName, t } from './builderParts';
import { fieldsOf, rowFieldsOf } from './builderState';
import classes from './builder.scss';

const h = React.createElement;
const LIST_ID = 'hive-builder-problems';

function describeProblem(problem, steps) {
  if (problem.kind === 'server') {
    return problem.message;
  }

  const step = steps[problem.step];
  const field = problem.field === null ? null : fieldsOf(step)[problem.field];
  const row = problem.row === null ? null : rowFieldsOf(field)[problem.row];
  const labelOf = (item) => item?.label?.trim() || item?.name?.trim() || t('untitled_field');
  const option = problem.option === null ? null : field?.options?.[problem.option];
  const owner = row ?? field;
  const parameters = {
    step: stepName(step),
    field: labelOf(field),
    owner: owner ? labelOf(owner) : stepName(step),
    name: problem.name ?? '',
    option: option?.label?.trim() || String(option?.value ?? ''),
  };
  const inGroup = problem.row !== null && ['missing_label', 'duplicate_name'].includes(problem.kind);

  return t(`problems.${problem.kind}${inGroup ? '_in_group' : ''}`, parameters);
}

function ProblemItem({ store, problem, steps }) {
  const text = describeProblem(problem, steps);
  const server = problem.kind === 'server';

  return problem.step === null
    ? h('span', { className: server ? `${classes.problemText} ${classes.problemTextServer}` : classes.problemText }, text)
    : h('span', { className: classes.problemLink },
      h(Button, { skin: 'link', icon: server ? 'su-exclamation-triangle' : undefined, onClick: () => store.steps.showProblem(problem) }, text));
}

/** A server problem comes first; every problem in the definition links to the place it is in. */
function ProblemList({ store, builder, problems }) {
  if (problems.length === 0) {
    return null;
  }

  const open = store.problemsOpen;

  return h('section', { 'aria-label': t('problems.label'), className: classes.problems },
    h('button', {
      type: 'button',
      'aria-expanded': open,
      'aria-controls': open ? LIST_ID : undefined,
      onClick: () => store.set({ problemsOpen: !open }),
      className: classes.problemsToggle,
    },
    icon('su-exclamation-triangle', classes.warningIcon),
    h('span', null, t('problems.title', { count: problems.length })),
    h('span', { className: classes.problemsHint }, t('problems.hint')),
    icon(open ? 'su-angle-up' : 'su-angle-down', classes.chevron)),
    open ? h('ul', { id: LIST_ID, className: classes.problemList }, problems.map((problem, index) => h('li', {
      key: `${problem.kind}-${problem.step}-${problem.field}-${problem.row}-${problem.option}-${index}`,
    }, h(ProblemItem, { store, problem, steps: builder.steps })))) : null);
}

export default observer(ProblemList);
