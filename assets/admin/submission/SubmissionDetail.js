import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { Avatar, Block, Button, CopyChip, Popover, TextArea, VisuallyHidden } from '../shared/ui';
import CancelDialog from './inbox/CancelDialog';
import CorrectAnswersDialog from './inbox/CorrectAnswersDialog';
import RowBadge from './inbox/RowBadge';
import { loadSubmission, postAction, resendConfirmation, updateSubmission } from './inbox/inboxRequests';
import { rowTitle } from './inbox/inboxState';
import PaneSections from './sections/PaneSections';
import styles from './SubmissionDetail.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.submission.inbox.detail.${key}`);

const NOTE_MAX_LENGTH = 10000;

const notify = (type, text) => snackbarStore.add({ type, text }, 6000);

/** Loads the submission again after each change, and gives the list the person's new row. */
function useDetail(id, onChanged, setNote) {
  const [detail, setDetail] = useState(null);
  const [error, setError] = useState(false);
  const [version, setVersion] = useState(0);
  const changed = useRef(false);

  useEffect(() => {
    let current = true;
    setError(false);
    loadSubmission(id)
      .then((data) => {
        if (!current) {
          return;
        }
        setDetail(data);
        if (version === 0) {
          setNote(data.internalNote || '');
        }
        if (changed.current) {
          changed.current = false;
          onChanged?.(data.row);
        }
      })
      .catch(() => current && setError(true));

    // A newer selection or reload wins when answers arrive out of order.
    return () => {
      current = false;
    };
  }, [id, version]);

  const refresh = useCallback(() => {
    changed.current = true;
    setVersion((value) => value + 1);
  }, []);

  return { detail, error, setError, refresh };
}

/** `busy` blocks a second click before the request returns; the buttons stay disabled until then. */
function useRunner(refresh) {
  const [busy, setBusy] = useState(null);
  const run = (key, request, onError) => {
    if (busy !== null) {
      return;
    }
    setBusy(key);
    request()
      .then(refresh)
      .catch(onError)
      .finally(() => setBusy(null));
  };

  return [busy, run];
}

function NoteBlock({ id, note, setNote, saved, editable, busy, onSave }) {
  const noteId = `hive-internal-note-${id}`;

  return h(Block, { title: t('note') },
    h(VisuallyHidden, { as: 'label', htmlFor: noteId }, t('internal_note')),
    h(TextArea, {
      id: noteId,
      className: styles.note,
      value: note,
      maxLength: NOTE_MAX_LENGTH,
      disabled: !editable,
      placeholder: t('note_placeholder'),
      onChange: (event) => setNote(event.target.value),
    }),
    editable && note !== saved
      ? h('div', { className: styles.noteSave },
        h(Button, { variant: 'primary', small: true, disabled: busy !== null, 'aria-busy': busy === 'save' ? 'true' : undefined, onClick: onSave }, translate('sulu_admin.save')))
      : null);
}

function MoreMenu({ canMail, canCorrect, canCancel, isOrder, deletable, busy, onMail, onCorrect, onCancel, onDelete }) {
  if (!canMail && !canCancel && !deletable) {
    return null;
  }

  return h(Popover, { label: t('more'), icon: 'more', iconOnly: true, small: false, variant: 'ghost', align: 'end', menu: true }, ({ close }) => [
    canMail ? h(Button, { key: 'mail', variant: 'ghost', disabled: busy !== null, onClick: () => { close(); onMail(); } }, translate('yiggle_hive.submission.inbox.resend.button')) : null,
    canCorrect ? h(Button, { key: 'correct', variant: 'ghost', disabled: busy !== null, onClick: () => { close(); onCorrect(); } }, t('correct')) : null,
    canCancel ? h(Button, { key: 'cancel', variant: 'ghost', disabled: busy !== null, onClick: () => { close(); onCancel(); } }, t(isOrder ? 'cancel_order' : 'cancel')) : null,
    deletable ? h(Button, { key: 'delete', variant: 'ghost', disabled: busy !== null, onClick: () => { close(); onDelete(); } }, t('delete')) : null,
  ]);
}

function DetailHeader({ id, title, detail, editable, busy, actions, menu }) {
  const followsUp = detail.followUp === true;

  return h('header', { className: styles.head },
    h('div', { className: styles.who },
      h(Avatar, { name: title, colorKey: id, large: true }),
      h('div', null,
        h('h2', { className: styles.name }, title),
        h('div', { className: styles.tags }, h(CopyChip, { text: detail.reference }), h(RowBadge, { row: detail.row, followUp: followsUp })))),
    h('div', { className: styles.actions },
      followsUp && editable
        ? h(Button, {
          variant: detail.handled ? 'ghost' : 'accent',
          icon: detail.handled ? null : 'check',
          disabled: busy !== null,
          'aria-busy': busy === 'save' ? 'true' : undefined,
          onClick: () => actions.toggleHandled(!detail.handled),
        }, detail.handled ? t('mark_not_handled') : t('handled'))
        : null,
      menu));
}

/** After any action the detail reloads and the list gets the person's new row. */
export default function SubmissionDetail({ id, name, editable, deletable, onChanged, onDelete }) {
  const [note, setNote] = useState('');
  const [cancelOpen, setCancelOpen] = useState(false);
  const [correctOpen, setCorrectOpen] = useState(false);
  const { detail, error, setError, refresh } = useDetail(id, onChanged, setNote);
  const [busy, run] = useRunner(refresh);
  // A dialog action (the refund) reports the server's message; a plain action only reloads.
  const actionDone = useCallback((message) => {
    if (typeof message === 'string' && message !== '') {
      notify('success', message);
    }
    refresh();
  }, [refresh]);

  if (error) {
    return h('p', { className: styles.error, role: 'alert' }, t('error'));
  }
  if (!detail) {
    return h(Loader);
  }

  const title = name || rowTitle(detail.row);
  const actions = {
    toggleHandled: (handled) => run('save', () => updateSubmission(id, { handled, internalNote: detail.internalNote }), () => setError(true)),
    resend: () => run(
      'resend',
      () => resendConfirmation(id).then((data) => notify('success', data?.message || translate('yiggle_hive.submission.inbox.resend.sent_all'))),
      (failure) => notify('error', failure.message || translate('yiggle_hive.submission.inbox.resend.error')),
    ),
  };
  const saveNote = () => run('save', () => updateSubmission(id, { internalNote: note }).then((data) => setNote(data.internalNote || '')), () => setError(true));
  const menu = h(MoreMenu, { canMail: editable, onMail: actions.resend, canCorrect: editable && detail.correctable === true, onCorrect: () => setCorrectOpen(true), canCancel: editable && detail.cancellable === true, isOrder: detail.order === true, deletable, busy, onCancel: () => setCancelOpen(true), onDelete });

  return h(React.Fragment, null,
    h(DetailHeader, { id, title, detail, editable, busy, actions, menu }),
    h('div', { className: styles.blocks },
      h(PaneSections, { sections: detail.sections, post: postAction, onDone: actionDone, beforeHistory: h(NoteBlock, { key: 'note', id, note, setNote, saved: detail.internalNote || '', editable, busy, onSave: saveNote }) })),
    cancelOpen
      ? h(CancelDialog, { id, name: title, onClose: () => setCancelOpen(false), onDone: (message) => { setCancelOpen(false); actionDone(message); } })
      : null,
    correctOpen
      ? h(CorrectAnswersDialog, { id, onClose: () => setCorrectOpen(false), onDone: (message) => { setCorrectOpen(false); actionDone(message); } })
      : null,
  );
}
