import React from 'react';
import { Badge, Button, Icon, Select, VisuallyHidden, classNames } from '../../shared/ui';
import { serverLabel, t } from './editorText';
import styles from './InvoicePage.scss';
import { blockOf, canGoIn, canRemove, placementViolation, placementsIn } from './invoiceLayoutState';

const h = React.createElement;

const KEYBOARD_HINT_ID = 'yh-il-keyboard-hint';

export const blockId = (at) => `yh-il-block-${at.zone}-${at.index}`;

const sameAt = (a, b) => Boolean(a && b) && a.zone === b.zone && a.index === b.index;

function blockLabel(catalog, placement) {
  const block = blockOf(catalog, placement.block);

  return block ? serverLabel(block.label) : t('unavailable_block');
}

function BlockTools({ catalog, definition, at, onStep, onMove, onRemove }) {
  const placement = placementsIn(definition, at.zone)[at.index];
  const block = blockOf(catalog, placement.block);
  const count = placementsIn(definition, at.zone).length;
  const otherZones = catalog.zones.filter((zone) => zone.key !== at.zone && canGoIn(block, zone.key));

  return h('div', { className: styles.tools },
    h(Button, { small: true, iconOnly: true, icon: 'chevronUp', disabled: at.index === 0, onClick: () => onStep(at, -1) }, t('move_up')),
    h(Button, { small: true, iconOnly: true, icon: 'chevronDown', disabled: at.index === count - 1, onClick: () => onStep(at, 1) }, t('move_down')),
    otherZones.length > 0 ? h(Select, {
      shape: 'pill',
      'aria-label': t('move_to'),
      placeholder: t('move_to'),
      value: null,
      items: otherZones.map((zone) => ({ value: zone.key, label: serverLabel(zone.label) })),
      onChange: (zone) => onMove(at, { zone, index: Number.MAX_SAFE_INTEGER }),
    }) : null,
    canRemove(catalog, placement)
      ? h(Button, { small: true, variant: 'ghost', icon: 'trash', onClick: () => onRemove(at) }, t('remove'))
      : h(Badge, { tone: 'neutral' }, t('required')));
}

function PlacedBlock({ catalog, definition, at, selected, invalid, readOnly, onSelect, onStep, onRemove, onDragStart, onDragEnd }) {
  const placement = placementsIn(definition, at.zone)[at.index];
  const block = blockOf(catalog, placement.block);
  const handleKeyDown = (event) => {
    if (readOnly) {
      return;
    }
    if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
      event.preventDefault();
      onStep(at, event.key === 'ArrowUp' ? -1 : 1);
    } else if ((event.key === 'Delete' || event.key === 'Backspace') && canRemove(catalog, placement)) {
      event.preventDefault();
      onRemove(at);
    }
  };
  const className = classNames(styles.block, invalid && styles.invalid, !block && styles.unavailable);

  return h('button', {
    id: blockId(at),
    type: 'button',
    className,
    'aria-pressed': selected ? 'true' : 'false',
    'aria-describedby': readOnly ? undefined : KEYBOARD_HINT_ID,
    draggable: readOnly ? undefined : 'true',
    onClick: () => onSelect(at),
    onKeyDown: handleKeyDown,
    onDragStart: readOnly ? undefined : (event) => {
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', placement.block);
      onDragStart({ key: placement.block, from: at });
    },
    onDragEnd,
  },
  readOnly ? null : h('span', { className: styles.blockGrip, 'aria-hidden': 'true' }, h(Icon, { name: 'grip', size: 14 })),
  h('span', { className: styles.blockLabel }, blockLabel(catalog, placement)),
  block?.required ? h(Badge, { tone: 'neutral' }, t('required')) : null);
}

function Zone({ catalog, zone, drag, readOnly, warning, onDrop, children }) {
  const [over, setOver] = React.useState(false);
  const block = drag ? blockOf(catalog, drag.key) : null;
  const open = Boolean(drag) && canGoIn(block, zone.key);
  const className = classNames(styles.zone, zone.key === 'footer' && styles.footer, open && over && styles.target, drag && !open && styles.closed);
  const titleId = `yh-il-zone-${zone.key}`;

  return h('section', {
    className,
    style: { '--hive-zone': zone.key },
    'aria-labelledby': titleId,
    onDragOver: readOnly || !open ? undefined : (event) => {
      event.preventDefault();
      setOver(true);
    },
    onDragLeave: () => setOver(false),
    onDrop: readOnly || !open ? undefined : (event) => {
      event.preventDefault();
      setOver(false);
      onDrop(zone.key, Number.MAX_SAFE_INTEGER);
    },
  },
  h('h3', { id: titleId, className: styles.zoneTitle }, serverLabel(zone.label)),
  warning ? h('p', { className: styles.zoneWarning }, t('zone_too_full', { estimated: warning.estimated, available: warning.available })) : null,
  children);
}

/** The A4 page with its zones in the places the renderer puts them. */
export default function InvoicePage({
  catalog, definition, selected, violations, readOnly, accentColor, warnings, drag,
  onSelect, onMove, onAdd, onStep, onRemove, onDragStart, onDragEnd,
}) {
  const drop = (zone, index) => {
    if (drag?.from) {
      onMove(drag.from, { zone, index });
    } else if (drag) {
      onAdd(drag.key, zone);
    }
    onDragEnd();
  };

  return h('div', { className: styles.page, role: 'group', 'aria-label': t('page') },
    h('span', { className: styles.rule, style: { '--hive-accent': accentColor }, 'aria-hidden': 'true' }),
    readOnly ? null : h(VisuallyHidden, { as: 'p', id: KEYBOARD_HINT_ID }, t('keyboard_hint')),
    catalog.zones.map((zone) => h(Zone, {
      key: zone.key, catalog, zone, drag, readOnly, warning: (warnings ?? []).find((item) => item.zone === zone.key), onDrop: drop,
    },
      h('ol', { className: styles.zoneList }, placementsIn(definition, zone.key).map((placement, index) => {
        const at = { zone: zone.key, index };
        const error = placementViolation(violations, at);
        const isSelected = sameAt(selected, at);

        return h('li', { key: `${placement.block}-${index}` },
          h(PlacedBlock, {
            catalog, definition, at, selected: isSelected, invalid: error !== null, readOnly, onSelect, onStep, onRemove, onDragStart, onDragEnd,
          }),
          error ? h('p', { className: styles.blockError }, error) : null,
          isSelected && !readOnly ? h(BlockTools, { catalog, definition, at, onStep, onMove, onRemove }) : null);
      })))));
}
