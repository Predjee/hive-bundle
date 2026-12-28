import React, { useEffect, useState } from 'react';
import { Checkbox } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { ConsequenceDialog } from '../../shared/ui';
import { FieldLabel, TextInput } from '../../shared/ui/Field';
import { correctCustomerEmail, loadCustomerEmail } from './inboxRequests';
import classes from './EmailDialog.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.submission.inbox.email.${key}`);

const FIELD = 'hive-customer-email';

/** A mistyped address: without this the customer never gets a mail. */
export default function EmailDialog({ id, onClose, onDone }) {
  const [email, setEmail] = useState('');
  const [finished, setFinished] = useState(null);
  const [resend, setResend] = useState(true);
  const [errorText, setErrorText] = useState(t('error'));

  useEffect(() => {
    let current = true;
    loadCustomerEmail(id).then((data) => {
      if (current) {
        setEmail(data.email || '');
        setFinished(data.finished === true);
      }
    }, () => current && setFinished(false));

    return () => {
      current = false;
    };
  }, [id]);

  const confirm = () => correctCustomerEmail(id, email, resend && finished === true).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('error'));
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title: t('title'),
    consequences: [t('outcome')],
    action: t('confirm'),
    cancelText: translate('sulu_admin.cancel'),
    errorText,
    confirmDisabled: finished === null || email.trim() === '',
    onConfirm: confirm,
    onCancel: onClose,
  }, h('div', { className: classes.fields },
    h('div', null,
      h(FieldLabel, { htmlFor: FIELD }, t('label')),
      h(TextInput, { id: FIELD, type: 'email', value: email, disabled: finished === null, onChange: (event) => setEmail(event.target.value) })),
    finished === true ? h(Checkbox, { checked: resend, onChange: setResend }, t('resend')) : null));
}
