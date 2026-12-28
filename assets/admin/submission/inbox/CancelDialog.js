import React, { useEffect, useState } from 'react';
import { Checkbox } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { ConsequenceDialog } from '../../shared/ui';
import { loadCancelOptions, postCancel } from './inboxRequests';
import classes from './CancelDialog.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.cancel.${key}`, parameters);

/** An order of products reads as an order, not as a registration. */
const wordsOf = (options) => (key, parameters) => t(options?.order === true ? `order.${key}` : key, parameters);

function consequencesOf(options, name, places, releasing) {
  const w = wordsOf(options);

  return [
    w('record_stays', { name }),
    ...(places > 0 ? [w(releasing ? 'places_released' : 'places_kept', { count: places })] : []),
    ...(options.waiting ? [w('no_places')] : []),
    ...(options.paid ? [t('no_refund')] : []),
    w(options.mail ? 'mail' : 'no_mail'),
  ];
}

/** Places can go back, money never: a paid registration points to *Refund money…* as the next step. */
export default function CancelDialog({ id, name, onClose, onDone }) {
  const [options, setOptions] = useState(null);
  const [loadFailed, setLoadFailed] = useState(false);
  const [releasePlaces, setReleasePlaces] = useState(false);
  const [errorText, setErrorText] = useState(t('error'));

  useEffect(() => {
    let current = true;
    loadCancelOptions(id).then(
      (data) => {
        if (current) {
          setReleasePlaces(data.release === true);
          setOptions(data);
        }
      },
      () => current && setLoadFailed(true),
    );

    return () => {
      current = false;
    };
  }, [id]);

  const w = wordsOf(options);
  const places = Number.isInteger(options?.places) ? options.places : 0;
  const releasing = releasePlaces && places > 0;

  const confirm = () => postCancel(id, releasing).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('error'));
      throw error;
    },
  );

  let body = null;
  if (loadFailed) {
    body = h('p', { role: 'alert', className: classes.problem }, t('load_error'));
  } else if (options === null) {
    body = h('p', { role: 'status', className: classes.status }, t('loading'));
  } else if (places > 0) {
    body = h('div', { className: classes.places },
      h(Checkbox, { checked: releasePlaces, onChange: setReleasePlaces }, w('release_places', { count: places })));
  }

  const consequences = options === null ? [] : consequencesOf(options, name, places, releasing);

  return h(ConsequenceDialog, {
    open: true,
    title: w('title'),
    consequences,
    irreversibleText: w('irreversible'),
    action: w('confirm'),
    cancelText: w('keep'),
    errorText,
    confirmDisabled: options === null,
    onConfirm: confirm,
    onCancel: onClose,
  }, body);
}
