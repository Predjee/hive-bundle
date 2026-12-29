import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import styles from './Tickets.scss';

const h = React.createElement;

const TABS = [
  ['yiggle_hive.tickets.event', 'yiggle_hive.tickets.tab.tickets'],
  ['yiggle_hive.tickets.planning', 'yiggle_hive.tickets.tab.planning'],
  ['yiggle_hive.tickets.sales', 'yiggle_hive.tickets.tab.sales'],
  ['yiggle_hive.tickets.door', 'yiggle_hive.tickets.tab.doors'],
  ['yiggle_hive.tickets.news', 'yiggle_hive.tickets.tab.news'],
];

/** The screens of one event, next to each other. Closed while something is not saved yet. */
export default function EventTabs({ router, disabled = false }) {
  const { id } = router.attributes;

  return h('nav', { className: styles.tabs, 'aria-label': translate('yiggle_hive.tickets.tab.label') }, TABS.map(([view, label]) => h('button', {
    key: view,
    type: 'button',
    className: styles.tab,
    disabled: disabled && view !== router.route.name,
    'aria-current': view === router.route.name ? 'page' : undefined,
    onClick: () => view !== router.route.name && router.navigate(view, { id }),
  }, translate(label))));
}
