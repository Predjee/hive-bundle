import React, { useEffect, useMemo, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { TextInput } from '../../shared/ui/Field';
import PillChoices from '../../shared/ui/PillChoices';
import SwitchRow from '../../shared/ui/SwitchRow';
import { loadRefundOptions, loadRefundPreview, postRefund } from './refundRequests';
import {
  createLatest,
  hasSelection,
  initialSelection,
  Mode,
  newIdempotencyKey,
  previewQuery,
  refundableLines,
  selectedQuantities,
  withQuantity,
} from './refundSelection';
import classes from './RefundDialog.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.refund.dialog.${key}`, parameters);

const PREVIEW_DELAY = 200;

function LineQuantity({ name, line, selection, disabled, onChange }) {
  const id = `${name}-line-${line.key}`;

  return h('li', { className: classes.line },
    h('div', null,
      h('label', { htmlFor: id, className: classes.lineLabel }, line.label),
      h('span', { id: `${id}-left`, className: classes.left }, t('left', { left: line.left, quantity: line.quantity }), line.paid ? ` · ${t('paid', { amount: line.paid })}` : null),
    ),
    h(TextInput, {
      id,
      type: 'number',
      className: classes.quantity,
      inputMode: 'numeric',
      min: 0,
      max: line.left,
      step: 1,
      value: selection.quantities[line.key] ?? 0,
      disabled,
      'aria-describedby': `${id}-left`,
      onChange: (event) => onChange(withQuantity(selection, line, event.target.value)),
    }),
  );
}

function Selection({ name, lines, split, selection, disabled, onChange }) {
  return h(React.Fragment, null,
    h(PillChoices, {
      name,
      legend: t('what'),
      value: selection.mode,
      disabled,
      choices: [{ value: Mode.ALL, label: t('everything') }, { value: Mode.PART, label: t('part') }],
      onChange: (mode) => onChange({ ...selection, mode }),
    }),
    selection.mode === Mode.PART
      ? h(React.Fragment, null,
        split ? h('p', { className: classes.status }, t('split')) : null,
        h('ul', { className: classes.lines }, ...lines.map((line) => h(LineQuantity, { key: line.key, name, line, selection, disabled, onChange }))),
      )
      : null,
  );
}

function useRefundOptions(endpoint) {
  const [options, setOptions] = useState(null);
  const [loadFailed, setLoadFailed] = useState(false);
  useEffect(() => {
    let current = true;
    loadRefundOptions(endpoint).then(
      (data) => current && setOptions(data),
      () => current && setLoadFailed(true),
    );

    return () => {
      current = false;
    };
  }, [endpoint]);

  return { options, loadFailed };
}

/** Asks the server for the amount a little after the selection settles; only the latest answer counts. */
function usePreview(endpoint, query, selected) {
  const latest = useMemo(createLatest, []);
  const [preview, setPreview] = useState({ state: 'idle', data: null, message: null });
  useEffect(() => {
    if (!selected) {
      latest.next();
      setPreview({ state: 'idle', data: null, message: null });
      return undefined;
    }
    const ticket = latest.next();
    setPreview((previous) => ({ ...previous, state: 'loading', message: null }));
    const timer = setTimeout(() => {
      loadRefundPreview(endpoint, query).then(
        (data) => latest.isLatest(ticket) && setPreview({ state: 'ready', data, message: null }),
        (error) => latest.isLatest(ticket) && setPreview({ state: 'failed', data: null, message: error.message || t('load_error') }),
      );
    }, PREVIEW_DELAY);

    return () => clearTimeout(timer);
  }, [endpoint, query, selected]);

  return preview;
}

function RefundChoices({ name, lines, split, selection, setSelection, places, isPart, order, releasePlaces, setReleasePlaces, attempted, selected, preview }) {
  return h(React.Fragment, null,
    // A retry after a failure must post what the first attempt posted, under the same key.
    h('fieldset', { disabled: attempted, className: classes.choices },
      h(Selection, { name, lines, split, selection, disabled: attempted, onChange: setSelection }),
      places > 0
        ? h('div', { className: classes.places },
          h(SwitchRow, { id: `${name}-places`, label: order ? t('release_items') : isPart && places > 1 ? t('release_part') : t('release_places', { count: places }), checked: releasePlaces, disabled: attempted, onChange: setReleasePlaces }),
        )
        : null,
    ),
    !selected ? h('p', { role: 'status', className: classes.status }, translate('yiggle_hive.commerce.refund.errors.nothing_selected')) : null,
    preview.state === 'failed' ? h('p', { role: 'alert', className: classes.problem }, preview.message) : null,
  );
}

function consequencesOf(options, preview, releasing, places, isPart) {
  return [
    preview.state === 'ready' && preview.data !== null ? preview.data.sentence : t('calculating'),
    ...(options?.consequences?.creditNote ? [t('credit_note')] : []),
    ...(options?.consequences?.mail ? [t('mail')] : []),
    ...(releasing ? [options?.order === true ? t('items_released') : isPart && places > 1 ? t('part_released') : t('places_released', { count: places })] : []),
  ];
}

let dialogs = 0;

/**
 * The amount is the one the server works out for the selection. Only the selection and one idempotency key per dialog
 * are posted.
 */
export default function RefundDialog({ endpoint, onClose, onDone }) {
  const [name] = useState(() => {
    dialogs += 1;
    return `hive-refund-${dialogs}`;
  });
  const [key] = useState(() => newIdempotencyKey());
  const { options, loadFailed } = useRefundOptions(endpoint);
  const [selection, setSelection] = useState(initialSelection);
  const [attempted, setAttempted] = useState(false);
  const [errorText, setErrorText] = useState(t('error'));
  const [releasePlaces, setReleasePlaces] = useState(false);
  const lines = useMemo(() => refundableLines(options), [options]);
  const quantities = useMemo(() => selectedQuantities(selection, lines), [selection, lines]);
  const selected = options !== null && hasSelection(selection, lines);
  const preview = usePreview(endpoint, previewQuery(quantities), selected);
  const ready = preview.state === 'ready' && preview.data !== null;
  const places = Number.isInteger(options?.places) ? options.places : 0;
  const isPart = selection.mode !== Mode.ALL;
  const releasing = releasePlaces && places > 0;

  const confirm = () => {
    setAttempted(true);

    return postRefund(endpoint, quantities, key, releasing).then(
      (result) => onDone(result?.message ?? null),
      (error) => {
        setErrorText(error.message || t('error'));
        throw error;
      },
    );
  };
  const consequences = consequencesOf(options, preview, releasing, places, isPart);
  const body = loadFailed
    ? h('p', { role: 'alert', className: classes.problem }, t('load_error'))
    : options === null
      ? h('p', { role: 'status', className: classes.status }, t('calculating'))
      : h(RefundChoices, { name, lines, split: options.split === true, selection, setSelection, places, isPart, order: options.order === true, releasePlaces, setReleasePlaces, attempted, selected, preview });

  return h(ConsequenceDialog, {
    open: true,
    title: t('title'),
    consequences: selected ? consequences : consequences.slice(1),
    irreversibleText: t('irreversible'),
    action: t('confirm'),
    amount: ready ? { amount: preview.data.amount, currency: preview.data.currency, locale: preview.data.locale } : null,
    cancelText: t('cancel'),
    errorText,
    confirmDisabled: !ready,
    onConfirm: confirm,
    onCancel: onClose,
  }, body);
}
