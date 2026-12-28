import React, { useEffect, useState } from 'react';
import { Checkbox } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { ConsequenceDialog } from '../../shared/ui';
import { FieldLabel, TextArea, TextInput } from '../../shared/ui/Field';
import { correctAnswers, loadTypedAnswers } from './inboxRequests';
import classes from './CorrectAnswersDialog.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.submission.inbox.correct.${key}`);

const NONE = { answers: [], email: null, finished: false, order: false };

/** Somebody calls: a name is misspelled, another runner takes the place, or the mail address was wrong. */
export default function CorrectAnswersDialog({ id, onClose, onDone }) {
  const [asked, setAsked] = useState(null);
  const [changed, setChanged] = useState({});
  const [resend, setResend] = useState(null);
  const [errorText, setErrorText] = useState(t('error'));

  useEffect(() => {
    let current = true;
    loadTypedAnswers(id).then((data) => current && setAsked(data), () => current && setAsked(NONE));

    return () => {
      current = false;
    };
  }, [id]);

  const { answers, email, finished, order } = asked ?? NONE;
  const mailable = finished && email !== null;
  // Another address has had no mail yet, so that one gets it unless the editor says otherwise.
  const sends = mailable && (resend ?? changed[email] !== undefined);
  const confirm = () => correctAnswers(id, changed, sends).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('error'));
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title: t('title'),
    consequences: [t('outcome'), order ? t('outcome_order') : null].filter(Boolean),
    action: t('confirm'),
    cancelText: translate('sulu_admin.cancel'),
    errorText,
    confirmDisabled: Object.keys(changed).length === 0,
    onConfirm: confirm,
    onCancel: onClose,
  }, h('div', { className: classes.fields },
    answers.map(({ key, label, type, value }) => h('div', { key },
      h(FieldLabel, { htmlFor: `hive-answer-${key}` }, label),
      h(type === 'textarea' ? TextArea : TextInput, {
        id: `hive-answer-${key}`,
        value: changed[key] ?? value,
        onChange: (event) => setChanged({ ...changed, [key]: event.target.value }),
      }))),
    mailable ? h(Checkbox, { checked: sends, onChange: setResend }, t('resend')) : null));
}
