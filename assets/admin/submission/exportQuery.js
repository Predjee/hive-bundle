import { VALUE_INPUT } from '../form/conditionSources';

export const emptyFilter = () => ({ key: null, operator: null, value: null });

/** A rule without a value it needs is left out rather than sent half. */
export const isComplete = (filter) => {
  if (!filter.key || !filter.operator) {
    return false;
  }
  const input = VALUE_INPUT[filter.operator];

  return !input || (Array.isArray(filter.value) ? filter.value.length > 0 : filter.value !== null && filter.value !== '');
};

/** The questions per step, in the order of the form. */
export function stepsOf(fields) {
  const groups = [];
  fields.forEach((field) => {
    const last = groups[groups.length - 1];
    if (last && last.step === field.step) {
      last.fields.push(field);
    } else {
      groups.push({ step: field.step, title: field.stepTitle, fields: [field] });
    }
  });

  return groups;
}

/** No status chosen sends an empty one, so the server exports every status rather than its default. */
export function exportQuery({ statuses, from, to, minTotal, maxTotal, filters }) {
  const query = new URLSearchParams();
  statuses.forEach((status) => query.append('statuses[]', status));
  if (statuses.length === 0) {
    query.append('statuses', '');
  }
  [['from', from], ['to', to], ['minTotal', minTotal], ['maxTotal', maxTotal]].forEach(([name, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
      query.append(name, value);
    }
  });
  if (filters.length > 0) {
    query.append('filters', JSON.stringify(filters.map(({ key, operator, value }) => ({ key, operator, value: VALUE_INPUT[operator] ? value : null }))));
  }

  return query.toString();
}
