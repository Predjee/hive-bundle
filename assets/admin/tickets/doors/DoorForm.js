import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Dialog, FieldLabel, Hint, Note, Select, SwitchRow, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { written } from './doorsModel';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.tickets.doors.${key}`);

/** What a door is called, what it checks and what its phones may do. */
export default function DoorForm({ door, parts, openers, maySell, mayBlock, onSave, onClose }) {
  const [value, setValue] = useState(door);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  const change = (field) => (next) => setValue({ ...value, [field]: next });

  const save = () => {
    setBusy(true);
    setError(null);
    onSave(value.id, written(value)).catch((problem) => {
      setBusy(false);
      setError(problem.message || translate('yiggle_hive.admin.request_failed'));
    });
  };

  return h(Dialog, { open: true, title: value.id === null ? t('make') : t('change'), cancelText: t('cancel'), confirmText: value.id === null ? t('make') : t('save'), confirmDisabled: value.name.trim() === '' || value.until === '', confirmLoading: busy, describedByContent: false, onCancel: onClose, onConfirm: save },
    error !== null && h(Note, { tone: 'attention' }, error),
    h('div', { className: styles.stack },
      h('div', null,
        h(FieldLabel, { htmlFor: 'hive-door-name' }, t('name')),
        h(TextInput, { id: 'hive-door-name', value: value.name, maxLength: 80, onChange: ({ target }) => change('name')(target.value) })),
      parts.length > 1 && h('div', null,
        h(FieldLabel, { htmlFor: 'hive-door-part' }, t('part')),
        h(Select, { id: 'hive-door-part', value: value.part ?? '', items: [{ value: '', label: t('part_any') }, ...parts.map((part) => ({ value: part.id, label: part.name }))], onChange: (part) => change('part')(part || null) })),
      h('div', null,
        h(FieldLabel, { htmlFor: 'hive-door-until' }, t('until')),
        h(TextInput, { id: 'hive-door-until', type: 'date', value: value.until, onChange: ({ target }) => change('until')(target.value) }),
        h(Hint, null, t('until_text'))),
      openers.length > 0 && h('div', null,
        h(FieldLabel, { htmlFor: 'hive-door-opens' }, t('opens')),
        h(Select, { id: 'hive-door-opens', value: value.opens ?? '', items: [{ value: '', label: t('opens_none') }, ...openers.map((gate) => ({ value: gate.id, label: gate.name }))], onChange: (gate) => change('opens')(gate || null) }),
        h(Hint, null, t('opens_text'))),
      h(SwitchRow, { id: 'hive-door-sells', label: t('sells'), describedBy: 'hive-door-sells-text', checked: value.sells, disabled: !maySell, onChange: change('sells') }),
      h(Hint, { id: 'hive-door-sells-text' }, maySell ? t('sells_text') : t('no_right')),
      h(SwitchRow, { id: 'hive-door-blocks', label: t('blocks'), describedBy: 'hive-door-blocks-text', checked: value.blocks, disabled: !mayBlock, onChange: change('blocks') }),
      h(Hint, { id: 'hive-door-blocks-text' }, mayBlock ? t('blocks_text') : t('no_right'))));
}
