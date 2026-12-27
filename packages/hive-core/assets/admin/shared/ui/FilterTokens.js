import React, { useEffect, useRef } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import Icon from './Icon';
import { focusAfterRemoval } from './components';
import styles from './FilterTokens.scss';

const h = React.createElement;

/**
 * After a removal the focus moves to the next filter; when none is left, `onRemove` decides where it goes.
 *
 * @param {{label: string, filters: Array<{id: string, label: string}>, onRemove: function(string)}} props
 */
export default function FilterTokens({ label, filters, onRemove }) {
  const list = useRef(null);
  const pendingFocus = useRef(null);

  useEffect(() => {
    if (pendingFocus.current === null || !list.current) {
      return;
    }

    list.current.querySelectorAll('button')[pendingFocus.current]?.focus();
    pendingFocus.current = null;
  }, [filters]);

  if (filters.length === 0) {
    return null;
  }

  const remove = (index) => {
    pendingFocus.current = focusAfterRemoval(index, filters.length - 1);
    onRemove(filters[index].id);
  };

  return h('ul', { ref: list, className: styles.tokens, 'aria-label': label },
    filters.map((filter, index) => h('li', { key: filter.id, className: styles.token },
      h('span', null, filter.label),
      h('button', {
        type: 'button',
        className: styles.remove,
        'aria-label': translate('yiggle_hive.ui.remove_filter', { filter: filter.label }),
        onClick: () => remove(index),
      }, h(Icon, { name: 'x', size: 14 })))));
}
