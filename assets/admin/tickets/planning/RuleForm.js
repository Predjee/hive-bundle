import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { Button, Dialog, FieldLabel, Hint, MoneyInput, Note, PillChoices, SwitchRow, TextInput } from '../../shared/ui';
import { numberOf } from '../event/eventModel';
import { weekdays } from '../event/timesModel';
import tickets from '../Tickets.scss';
import styles from './Planning.scss';
import { ALL_DAY, hoursOfLines, isAllDay, linesOf, newLine, runThrough } from './planModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

const field = (id, label, input, hint = null) => h('div', { className: tickets.field }, h(FieldLabel, { htmlFor: id }, label), input, hint && h(Hint, null, hint));

/** The days that have the same hours. */
function Line({ line, number, currency, costsMore, onChange, onRemove }) {
  const id = `hive-plan-${number}`;
  const change = (values) => onChange({ ...line, ...values });
  const text = (key, label) => field(`${id}-${key}`, label, h(TextInput, { id: `${id}-${key}`, type: 'time', value: line[key], onChange: ({ target }) => change({ [key]: target.value }) }));
  const count = (key, label, hint) => field(`${id}-${key}`, label, h(TextInput, { id: `${id}-${key}`, type: 'number', min: key === 'minutes' ? 5 : 0, value: line[key] ?? '', onChange: ({ target }) => change({ [key]: numberOf(target.value) }) }), hint);

  return h('li', { className: tickets.record },
    h(PillChoices, { name: `${id}-days`, legend: t('on'), multiple: true, value: line.weekdays, onChange: (days) => change({ weekdays: days }), choices: weekdays(interfaceLocale()) }),
    h(SwitchRow, { id: `${id}-all-day`, label: translate('yiggle_hive.tickets.event.times_whole_day'), checked: isAllDay(line), onChange: (allDay) => change(allDay ? ALL_DAY : { starts: '10:00', ends: '17:00' }) }),
    h('div', { className: tickets.fields },
      !isAllDay(line) && text('starts', t('starts')),
      !isAllDay(line) && text('ends', t('ends')),
      !isAllDay(line) && count('minutes', t('minutes'), t('minutes_text')),
      count('places', t('each_places'), translate('yiggle_hive.tickets.event.kind_places_text')),
      costsMore && field(`${id}-surcharge`, translate('yiggle_hive.tickets.event.times_surcharge'), h(MoneyInput, { id: `${id}-surcharge`, value: line.surcharge || undefined, currency, locale: interfaceLocale(), onChange: (surcharge) => change({ surcharge: surcharge ?? 0 }) }), translate('yiggle_hive.tickets.event.times_surcharge_text'))),
    h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: onRemove }, t('line_remove')));
}

/** The usual week, or what is different from it in a period. */
export default function RuleForm({ rule, title, currency, costsMore, onSave, onClose }) {
  const [value, setValue] = useState({ name: rule.name, from: rule.from ?? '', until: rule.until ?? '' });
  const [lines, setLines] = useState(() => linesOf(rule.hours));
  const [state, setState] = useState({ busy: false, error: null });
  const text = (key, label, type, hint) => field(`hive-plan-${key}`, label, h(TextInput, { id: `hive-plan-${key}`, type, value: value[key], maxLength: type === 'text' ? 190 : undefined, onChange: ({ target }) => setValue({ ...value, [key]: target.value }) }), hint);
  const save = () => {
    setState({ busy: true, error: null });
    onSave({ ...rule, name: value.name.trim(), from: value.from || null, until: value.until || null, hours: hoursOfLines(lines) })
      .catch((problem) => setState({ busy: false, error: problem.message || translate('yiggle_hive.admin.request_failed') }));
  };

  return h(Dialog, {
    open: true, size: 'large', title, cancelText: translate('yiggle_hive.tickets.event.cancel'), confirmText: translate('yiggle_hive.tickets.event.save'), confirmLoading: state.busy,
    confirmDisabled: !rule.usual && (value.name.trim() === '' || value.from === '' || value.until === ''), describedByContent: false, onCancel: onClose, onConfirm: save,
  },
  h('div', { className: tickets.stack },
    state.error !== null && h(Note, { tone: 'attention' }, state.error),
    !rule.usual && text('name', t('name'), 'text', t('name_text')),
    h('div', { className: tickets.fields }, text('from', t('from'), 'date', rule.usual ? t('season_text') : null), text('until', t('until'), 'date')),
    lines.length === 0 && h('p', { className: styles.shut }, rule.usual ? t('usual_closed') : t('rule_closed')),
    h('ul', { className: tickets.records }, lines.map((line, index) => h(Line, { key: index, number: index, line, currency, costsMore, onChange: (changed) => setLines(lines.map((one, at) => (at === index ? changed : one))), onRemove: () => setLines(lines.filter((one, at) => at !== index)) }))),
    runThrough(lines) && h(Note, { tone: 'info' }, t('overlap')),
    h('p', { className: tickets.presses }, h(Button, { icon: 'plus', onClick: () => setLines([...lines, newLine(lines)]) }, lines.length === 0 ? t('line_open') : t('line_add')))));
}
