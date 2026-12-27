import React, { useRef, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { SearchField } from '../../shared/ui';
import { useShownOnOpen } from '../../shared/ui/inView';
import { paletteGroups } from './builderState';
import { FieldTile } from './BuilderVisuals';
import styles from './FieldPalette.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.form.builder.${key}`);

/** `id` prefixes the element ids, so two open palettes do not share one. */
export default function FieldPalette({ id, catalog, onSelect, onClose, nested = false }) {
  const [query, setQuery] = useState('');
  const groups = paletteGroups(catalog, query);
  const panel = useRef(null);
  useShownOnOpen(panel);

  const handleKeyDown = (event) => {
    if (event.key === 'Escape') {
      event.preventDefault();
      event.stopPropagation();
      onClose();
    }
  };

  return h('div', {
    ref: panel,
    id,
    role: 'group',
    'aria-label': t('add_field'),
    className: nested ? `${styles.palette} ${styles.nested}` : styles.palette,
    onKeyDown: handleKeyDown,
  },
  h(SearchField, { id: `${id}-search`, label: t('search_field_types'), value: query, onChange: setQuery, autoFocus: true }),
  groups.length === 0
    ? h('p', { role: 'status', className: styles.empty }, t('no_field_types_found'))
    : groups.map((group) => h('div', { key: group.category, role: 'group', 'aria-labelledby': `${id}-${group.category}`, className: styles.group },
      h('h4', { id: `${id}-${group.category}`, className: styles.heading }, t(`field_category.${group.category}`)),
      h('ul', { className: styles.grid }, group.types.map((type) => h('li', { key: type.key },
        h('button', { type: 'button', className: styles.type, onClick: () => onSelect(type.key) },
          h(FieldTile, { icon: type.icon, category: type.category, size: 34 }),
          h('span', { className: styles.title }, type.title)),
      ))),
    )),
  );
}
