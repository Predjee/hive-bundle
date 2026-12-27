import React from 'react';
import { observer } from 'mobx-react';
import { Button, DropdownButton } from 'sulu-admin-bundle/components';
import { buttonAttributes } from '../../shared/ui';
import { fieldDragProps, isFieldDropTarget } from './builderDrag';
import { canMoveField } from './builderFields';
import { focusId } from './builderFocus';
import { grip, iconButton, stepName, t } from './builderParts';
import { conditionBadges, factsOf } from './builderText';
import { FieldTile } from './BuilderVisuals';
import RowFields from './RowFields';
import classes from './builder.scss';

const h = React.createElement;

function MoveToStep({ store, builder, index }) {
  const from = { step: builder.selectedStep, field: index };

  return h(DropdownButton, { skin: 'link', icon: 'su-arrow-right', label: t('move_to_step') },
    builder.steps.map((step, stepIndex) => {
      if (stepIndex === builder.selectedStep) {
        return false;
      }
      const allowed = canMoveField(builder.steps, from, stepIndex);
      const title = `${stepIndex + 1}. ${stepName(step)}`;

      return h(DropdownButton.Item, {
        key: step?.id || stepIndex,
        value: stepIndex,
        disabled: !allowed,
        onClick: (target) => store.fields.moveToStep(index, target),
      }, allowed ? title : t('step_has_field_name', { title }));
    }));
}

function FieldActions({ store, builder, index, label, focusKey }) {
  return h('div', { role: 'toolbar', 'aria-label': t('field_actions', { label }), className: classes.fieldToolbar },
    builder.steps.length > 1 ? MoveToStep({ store, builder, index }) : null,
    h(Button, { skin: 'link', icon: 'su-copy', onClick: () => store.fields.duplicate(index) }, t('duplicate_field')),
    h(Button, { skin: 'link', icon: 'su-trash-alt', buttonRef: buttonAttributes({ 'data-hive-focus': focusId('field-delete', focusKey) }), onClick: () => store.fields.requestDelete(index) }, t('delete_field')),
  );
}

/** A field of the selected step: selecting it opens its settings and its actions. */
function FieldCard({ store, builder, row, field, index, last, status }) {
  const selected = index === builder.selectedField;
  const label = row.label || t('untitled_field');
  const move = (to, direction) => store.fields.move({ step: builder.selectedStep, field: index }, { step: builder.selectedStep, field: to }, direction);

  return h('li', {
    className: classes.field,
    'data-selected': selected ? '' : undefined,
    'data-drop': isFieldDropTarget(store, index) ? '' : undefined,
    ...fieldDragProps(store, index),
  },
  h('div', { className: classes.fieldRow },
    store.readOnly ? null : grip(classes.fieldGrip),
    h('button', {
      type: 'button',
      'aria-current': selected ? 'true' : undefined,
      'data-hive-focus': focusId('field', row.key),
      title: label,
      onClick: () => store.fields.select(index, selected),
      className: classes.fieldButton,
    },
    h(FieldTile, { icon: row.icon, category: row.category }),
    h('span', { className: classes.fieldText },
      h('span', { className: classes.fieldLabel }, label),
      h('span', { className: classes.fieldType }, [row.typeLabel, ...factsOf(field, store.currency, store.locale)].join(' · ')),
      conditionBadges(status, store.locale))),
    store.readOnly ? null : h('span', { className: classes.actions },
      iconButton('chevronUp', t('move_up', { title: label }), () => move(index - 1, 'up'), index === 0, focusId('field-up', row.key)),
      iconButton('chevronDown', t('move_down', { title: label }), () => move(index + 1, 'down'), index === last, focusId('field-down', row.key)))),
  selected && !store.readOnly ? h(FieldActions, { store, builder, index, label, focusKey: row.key }) : null,
  h(RowFields, { store, builder, fieldIndex: index, groupLabel: label }),
  );
}

export default observer(FieldCard);
