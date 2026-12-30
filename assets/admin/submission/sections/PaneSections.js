import React, { useMemo, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceDateTime } from '../../shared/interfaceLocale';
import { Block, Button, StatusBadge } from '../../shared/ui';
import { actionDialog, hasActionDialog } from './actionDialogs';
import styles from './PaneSections.scss';
import { allowedActions, createActionRunner, isAllowedEndpoint } from './sectionActions';
import { answerRows, isAddress, isColor, linkAttributes, renderableSections } from './sectionRules';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.detail.${key}`, parameters);

const NOTICE_TONES = ['info', 'pending', 'problem'];

function AmountRow({ label, detail = null, amount }) {
  const details = (Array.isArray(detail) ? detail : [detail]).filter(Boolean);

  return h('div', { className: styles.amountRow },
    h('dt', null, label, ...details.map((text, index) => h('span', { key: index, className: styles.amountDetail }, text))),
    h('dd', null, amount),
  );
}

function Notice({ section, actions }) {
  const tone = NOTICE_TONES.includes(section.tone) ? section.tone : 'info';
  const link = linkAttributes(section.link, window.location.hash);

  return h(React.Fragment, null,
    h('p', { role: tone === 'problem' ? 'alert' : 'status', className: `${styles.notice} ${styles[tone]}` },
      section.text,
      link ? h('a', { ...link, className: styles.noticeLink }, section.link.label) : null,
    ),
    actions,
  );
}

// A colour shows beside its code, and a web address can be opened.
function renderValue(value) {
  if (isColor(value)) {
    return h('span', { className: styles.color }, h('span', { className: styles.swatch, style: { '--hive-sample': value }, 'aria-hidden': true }), value);
  }
  const link = isAddress(value) ? linkAttributes({ label: value, url: value }) : null;

  return link ? h('a', { ...link, className: styles.answerLink }, value) : value;
}

function renderAnswer(answer) {
  const rows = answerRows(answer);
  if (rows === null) {
    return renderValue(answer.value);
  }
  if (rows.length === 0) {
    return '–';
  }

  return h('ol', { className: styles.entries },
    ...rows.map((fields, rowIndex) =>
      h('li', { key: rowIndex, className: styles.entry },
        h('span', { className: styles.entryNumber, 'aria-hidden': true }, rowIndex + 1),
        h('dl', null,
          ...fields.map((field, index) =>
            h('div', { key: index, className: styles.entryField },
              h('dt', null, field.label),
              h('dd', null, renderValue(field.value)),
            ),
          ),
        ),
      ),
    ),
  );
}

const linesOf = (text) => (text ?? '').split('\n').filter(Boolean);

function Goods({ section, actions }) {
  return h(Block, { title: t(section.isRest ? 'goods_left' : 'goods') },
    h('ul', { className: styles.goods },
      ...section.items.map((item, index) =>
        h('li', { key: index }, h('strong', null, t('goods_quantity', { quantity: item.quantity })), h('span', null, item.label, item.number ? h('small', null, item.number) : null, ...linesOf(item.contents).map((text, line) => h('small', { key: `part-${line}` }, text)), ...linesOf(item.text).map((text, line) => h('small', { key: line }, h('b', null, text))))))),
    actions,
  );
}

// Each step its own block.
function Answers({ section, actions }) {
  const titled = section.steps.length > 1;

  return h(Block, { title: t('answers'), wide: true },
    ...section.steps.map((step, stepIndex) => [
      titled ? h('h4', { key: `s${stepIndex}`, className: styles.step }, step.title) : null,
      h('dl', { key: `l${stepIndex}`, className: styles.answers },
        ...step.answers.flatMap((answer, index) => {
          const wide = answerRows(answer) !== null ? styles.wide : undefined;

          return [
            h('dt', { key: `t${index}`, className: wide }, answer.label),
            h('dd', { key: `d${index}`, className: wide }, renderAnswer(answer)),
          ];
        }),
      ),
    ]).flat(),
    actions,
  );
}

function Money({ section, actions }) {
  return h(Block, { title: t('payment'), aside: section.status ? h(StatusBadge, { kind: 'payment', status: section.status }) : null },
    h('dl', { className: styles.amounts },
      ...section.lines.map((line, index) =>
        h(AmountRow, {
          key: `l${index}`,
          label: line.label,
          detail: [line.unitPrice ? t('quantity', { quantity: line.quantity, price: line.unitPrice }) : null, line.refunded ?? null],
          amount: line.amount,
        }),
      ),
      ...(section.discounts ?? []).map((discount, index) => h(AmountRow, { key: `d${index}`, label: discount.label, amount: discount.amount })),
      section.subtotal ? h(AmountRow, { key: 'subtotal', label: section.subtotalLabel, amount: section.subtotal }) : null,
      ...(section.vat ?? []).map((vat, index) => h(AmountRow, { key: `v${index}`, label: vat.label, amount: vat.amount })),
      h('div', { key: 'total', className: `${styles.amountRow} ${styles.total}` }, h('dt', null, t('total')), h('dd', null, section.total)),
      section.refunded ? h(AmountRow, { key: 'refunded', label: t('refunded'), amount: section.refunded }) : null,
    ),
    section.note ? h('p', { className: styles.footnote }, section.note) : null,
    section.method ? h('p', { className: styles.footnote }, section.method) : null,
    section.refundHint ? h('p', { className: styles.footnote }, section.refundHint) : null,
    actions,
  );
}

function Documents({ section, actions }) {
  return h(Block, { title: t('documents') },
    section.items.length === 0
      ? h('p', { className: styles.footnote }, t('documents_empty'))
      : h('ul', { className: styles.documents },
        ...section.items.map((item, index) =>
          h('li', { key: index },
            h('span', null, item.label),
            isAllowedEndpoint(item.href) ? h('a', { href: item.href, download: '' }, t('download')) : null,
          ),
        ),
      ),
    actions,
  );
}

function History({ section, actions }) {
  return h(Block, { title: t('timeline') },
    h('ol', { className: styles.timeline },
      ...section.events.map((event, index) =>
        h('li', { key: index }, event.label, h('time', { dateTime: event.at }, interfaceDateTime(event.at))),
      ),
    ),
    actions,
  );
}

// Each action's server message shows next to it.
function SectionActions({ section, post, onDone }) {
  const [state, setState] = useState({ running: null, error: null });
  const [dialog, setDialog] = useState(null);
  const runner = useMemo(() => createActionRunner(post, setState, t('action_error')), [post]);
  const actions = allowedActions(section, hasActionDialog);
  if (actions.length === 0) {
    return null;
  }
  const Dialog = dialog ? actionDialog(dialog.dialog) : null;

  return h('div', { className: styles.sectionActions },
    ...actions.map((action) =>
      h(Button, {
        key: action.key,
        small: true,
        variant: action.tone === 'primary' ? 'primary' : undefined,
        'aria-busy': state.running === action.key ? 'true' : undefined,
        disabled: state.running !== null || dialog !== null,
        onClick: () => (action.dialog ? setDialog(action) : runner.run(action).then((done) => done && onDone?.())),
      }, action.label),
    ),
    state.error ? h('p', { role: 'alert' }, state.error) : null,
    Dialog
      ? h(Dialog, {
        endpoint: dialog.endpoint,
        onClose: () => setDialog(null),
        onDone: (message) => {
          setDialog(null);
          onDone?.(message);
        },
      })
      : null,
  );
}

const renderers = { notice: Notice, goods: Goods, answers: Answers, money: Money, documents: Documents, history: History };

/**
 * In the order the server decided; `beforeHistory` (the pane's own note) goes before the history, or last when there is
 * none.
 */
export default function PaneSections({ sections, post, onDone, beforeHistory = null }) {
  const renderable = renderableSections(sections);
  const blocks = renderable.map(({ key, section }) =>
    h(renderers[section.type], {
      key,
      section,
      actions: post ? h(SectionActions, { section, post, onDone }) : null,
    }));
  const historyAt = renderable.findIndex(({ section }) => section.type === 'history');
  blocks.splice(historyAt === -1 ? blocks.length : historyAt, 0, beforeHistory);

  return h(React.Fragment, null, ...blocks);
}
