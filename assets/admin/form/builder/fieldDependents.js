// What depends on a field: rules of steps, fields, options and rows, and the mails that use it. Free of React and
// Sulu, so node tests cover it.

import { fieldsOf } from './builderState.js';
import { calculationsWith } from './formulas.js';
import { fieldAt, labelOf, listOf, nameOf, rulesOf, textOf, unique, uses } from './fieldParts.js';

// The mails and the settings in each that can use a field: variables in subjects and texts, rules and the
// customer's address field.
const MAIL_TEXTS = {
  admin: ['subject', 'mailTextAdmin'],
  customer: ['customerSubject', 'mailTextCustomer'],
  payment_failed: ['failedMailSubject', 'failedMailText'],
  payment_reminder: ['reminderMailSubject', 'reminderMailText'],
  payment_request: ['requestMailSubject', 'requestMailText'],
  payment_refunded: ['refundedMailSubject', 'refundedMailText'],
  invoice_reminder: ['invoiceReminderSubject', 'invoiceReminderText'],
};

/** The builder reads them to warn before a delete or move. */
export const MAIL_SETTING_KEYS = [...Object.values(MAIL_TEXTS).flat(), 'receivers', 'customerTextBlocks', 'customerEmailToField'];

export function fieldDeleteImpact(steps, at, mail = null) {
  const field = fieldAt(steps, at);
  const reference = { step: steps[at.step]?.id, name: nameOf(field) };
  if (!field || !reference.step || reference.name === '') {
    return { dependents: [], mails: [], prefill: textOf(field?.prefillParam) };
  }

  const dependents = unique(Array.from(conditionOwners(steps))
    .filter((owner) => !(owner.step === at.step && owner.field === at.field) && uses(owner.conditions, reference))
    .map((owner) => owner.label)
    .concat(calculationsWith(steps, reference.name)));

  return { dependents, mails: mailsUsing(mail, reference), prefill: textOf(field.prefillParam) };
}

/**
 * Parts whose rules use the field but now come before it, fields its own rules use that now come after it, and mail
 * rules that still point to its old step.
 */
export function moveWarnings(steps, at, mail = null, fromStepId = null) {
  const field = fieldAt(steps, at);
  const stepId = steps[at.step]?.id;
  const name = nameOf(field);
  if (!field || !stepId || name === '') {
    return { dependents: [], sources: [], mail: false };
  }

  const positions = fieldPositions(steps);
  const owners = Array.from(conditionOwners(steps));
  const before = (a, b) => a.step < b.step || (a.step === b.step && b.field !== null && a.field !== null && a.field < b.field);

  const dependents = owners
    .filter((owner) => !(owner.step === at.step && owner.field === at.field))
    .filter((owner) => uses(owner.conditions, { step: stepId, name }) && !before(at, owner))
    .map((owner) => owner.label);

  const sources = owners
    .filter((owner) => owner.step === at.step && owner.field === at.field)
    .flatMap((owner) => rulesOf(owner.conditions))
    .map((rule) => positions.get(referenceKey(rule?.field)))
    .filter((position) => position && !before(position, at))
    .map((position) => labelOf(fieldAt(steps, position)));

  const moved = fromStepId !== null && fromStepId !== stepId;

  return {
    dependents: unique(dependents),
    sources: unique(sources),
    mail: moved && mailRules(mail).some((conditions) => uses(conditions, { step: fromStepId, name })),
  };
}

// Option and row rules belong to their field.
function* conditionOwners(steps) {
  for (const [stepIndex, step] of steps.entries()) {
    yield { conditions: step?.conditions, step: stepIndex, field: null, label: textOf(step?.title) || String(stepIndex + 1) };

    for (const [fieldIndex, field] of fieldsOf(step).entries()) {
      const owner = (conditions, label) => ({ conditions, step: stepIndex, field: fieldIndex, label });
      yield owner(field?.conditions, labelOf(field));
      for (const option of listOf(field?.options)) {
        yield owner(option?.conditions, labelOf(field));
      }
      for (const rowField of listOf(field?.rowFields)) {
        const label = labelOf(rowField) || labelOf(field);
        yield owner(rowField?.conditions, label);
        for (const option of listOf(rowField?.options)) {
          yield owner(option?.conditions, label);
        }
      }
    }
  }
}

function fieldPositions(steps) {
  const positions = new Map();
  steps.forEach((step, stepIndex) => fieldsOf(step).forEach((field, fieldIndex) => {
    if (step?.id && nameOf(field) !== '') {
      positions.set(referenceKey({ step: step.id, name: nameOf(field) }), { step: stepIndex, field: fieldIndex });
    }
  }));

  return positions;
}

function mailsUsing(mail, reference) {
  if (!mail || typeof mail !== 'object') {
    return [];
  }

  const usesVariable = (text) => typeof text === 'string' && variablePattern(reference.name).test(text);
  const used = Object.entries(MAIL_TEXTS)
    .filter(([, keys]) => keys.some((key) => usesVariable(mail[key])))
    .map(([kind]) => kind);

  if (listOf(mail.receivers).some((receiver) => uses(receiver?.conditions, reference))) {
    used.push('admin');
  }
  if (
    textOf(mail.customerEmailToField) === reference.name
    || listOf(mail.customerTextBlocks).some((block) => usesVariable(block?.text) || uses(block?.conditions, reference))
  ) {
    used.push('customer');
  }

  return Object.keys(MAIL_TEXTS).filter((kind) => used.includes(kind));
}

function mailRules(mail) {
  return [...listOf(mail?.receivers), ...listOf(mail?.customerTextBlocks)].map((item) => item?.conditions);
}

// Matches {{name}}, {{name.part}}, {{name|fallback}} and the {{#name}} … {{/name}} loop, as MailTemplateRenderer does.
function variablePattern(name) {
  const escaped = name.replace(/[.*+?^${}()|[\]\\-]/g, '\\$&');

  return new RegExp(`\\{\\{\\s*[#/]?\\s*${escaped}(?:\\.[A-Za-z0-9_-]+)?\\s*(?:\\|[^{}]*)?\\}\\}`);
}

function referenceKey(reference) {
  return `${reference?.step}::${reference?.name}`;
}
