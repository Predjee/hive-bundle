import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, Dialog, FieldLabel, Hint, Note, SectionHeader, TextInput } from '../../shared/ui';
import { numberOf } from '../event/eventModel';
import tickets from '../Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

const number = (id, label, hint, value, onChange) => h('div', { className: tickets.field },
  h(FieldLabel, { htmlFor: id }, label),
  h(TextInput, { id, type: 'number', min: 1, value: value ?? '', 'aria-describedby': `${id}-hint`, onChange: ({ target }) => onChange(numberOf(target.value)) }),
  h(Hint, { id: `${id}-hint` }, hint));

function CrowdForm({ crowd, onSave, onClose }) {
  const [value, setValue] = useState(crowd);
  const [state, setState] = useState({ busy: false, error: null });
  const save = () => {
    setState({ busy: true, error: null });
    onSave(value).then(onClose, (problem) => setState({ busy: false, error: problem.message || translate('yiggle_hive.admin.request_failed') }));
  };

  return h(Dialog, { open: true, title: t('crowd'), cancelText: translate('yiggle_hive.tickets.event.cancel'), confirmText: translate('yiggle_hive.tickets.event.save'), confirmLoading: state.busy, describedByContent: false, onCancel: onClose, onConfirm: save },
    h('div', { className: tickets.stack },
      state.error !== null && h(Note, { tone: 'attention' }, state.error),
      number('hive-crowd-most', t('crowd_most'), t('crowd_most_text'), value.most, (most) => setValue({ ...value, most })),
      value.most !== null && number('hive-crowd-stay', t('crowd_stay'), t('crowd_stay_text'), value.stay, (stay) => setValue({ ...value, stay }))));
}

/** How many can be inside at once, whatever time they chose. */
export default function CrowdCard({ crowd, onSave }) {
  const [isOpen, setOpen] = useState(false);

  return h(Card, { as: 'section' },
    h(SectionHeader, { title: t('crowd'), help: crowd.most === null ? t('crowd_none') : t('crowd_says', { most: crowd.most, stay: crowd.stay ?? 0 }) }),
    h('p', { className: tickets.presses }, h(Button, { icon: crowd.most === null ? 'plus' : 'pen', onClick: () => setOpen(true) }, crowd.most === null ? t('crowd_set') : t('change'))),
    isOpen && h(CrowdForm, { crowd, onSave, onClose: () => setOpen(false) }));
}
