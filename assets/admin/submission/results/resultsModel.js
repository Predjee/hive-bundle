// No React or Sulu, so node tests cover it.

export const PERIODS = [0, 7, 30, 365];

/** The share of who answered, in whole percent; with several choices per answer the shares add up to more than 100. */
export function percent(count, answered) {
  return answered > 0 ? Math.round((100 * count) / answered) : 0;
}

/** Per step, in the order of the form. */
export function stepsOf(questions) {
  const steps = [];
  (Array.isArray(questions) ? questions : []).forEach((question) => {
    const last = steps[steps.length - 1];
    if (last?.title === question.step) {
      last.questions.push(question);
    } else {
      steps.push({ title: question.step, questions: [question] });
    }
  });

  return steps;
}

export const resultsUrl = (formId, days) => `/admin/api/hive/forms/${encodeURIComponent(formId)}/results${days > 0 ? `?days=${days}` : ''}`;
