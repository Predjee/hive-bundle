import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { getJson } from '../../shared/request';
import { Button, Card, formatMoney, ListFrame, Note, SectionHeader } from '../../shared/ui';
import EventTabs from '../EventTabs';
import styles from '../Tickets.scss';
import { dayText, widest } from './salesModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.overview.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';

const DAYS = 30;

function Kind({ kind }) {
  return h('li', { className: styles.person },
    h('span', { className: styles.what },
      h('strong', null, kind.name),
      h('span', { className: styles.sub }, kind.places === null ? t('sold', { count: kind.tickets }) : t('sold_of', { count: kind.tickets, places: kind.places })),
      kind.places > 0 && h('progress', { className: styles.track, max: kind.places, value: kind.tickets, 'aria-hidden': true })),
    h('span', { className: styles.sub }, t('came', { count: kind.came })));
}

/** How the sale goes, for who decides on another advertisement or a second evening. */
class SalesView extends React.Component {
  state = { sales: null, error: null, all: false };

  componentDidMount() {
    getJson(`/admin/api/hive/ticket-events/${encodeURIComponent(this.props.router.attributes.id)}/sales`).then((sales) => !this.gone && this.setState({ sales }), (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') }));
  }

  componentWillUnmount() {
    this.gone = true;
  }

  renderDays({ days, currency }) {
    const most = widest(days);
    const shown = this.state.all ? days : days.slice(0, DAYS);

    return h(Card, { as: 'section' },
      h(SectionHeader, { title: t('days') }),
      h('ul', { className: styles.list }, shown.map((day) => h('li', { key: day.day, className: styles.day },
        h('span', null, dayText(day.day, interfaceLocale())),
        h('progress', { className: styles.track, max: most, value: day.site + day.door, 'aria-hidden': true }),
        h('span', { className: styles.sub }, [t('sold', { count: day.site + day.door }), day.door > 0 && t('door', { count: day.door }), formatMoney(day.worthMinor, currency, interfaceLocale())].filter(Boolean).join(' · '))))),
      days.length > shown.length && h(Button, { small: true, onClick: () => this.setState({ all: true }) }, t('all_days', { count: days.length })));
  }

  render() {
    const { sales, error } = this.state;
    if (sales === null) {
      return error === null ? h(Loader) : h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }

    return h(ListFrame, null, h('div', { className: styles.stack },
      h('h2', { className: styles.title }, sales.title),
      h(EventTabs, { router: this.props.router }),
      h(Card, null,
        h('p', { className: styles.total }, [t('sold', { count: sales.tickets }), formatMoney(sales.worthMinor, sales.currency, interfaceLocale())].join(' · ')),
        h('p', { className: styles.sub }, t('worth_text'))),
      h(Card, { as: 'section' },
        h(SectionHeader, { title: t('kinds') }),
        h('ul', { className: styles.list }, sales.kinds.map((kind) => h(Kind, { key: kind.id, kind })))),
      sales.days.length > 0 && this.renderDays(sales),
      h('p', { className: styles.presses }, h(Button, { icon: 'download', small: true, href: `/admin/api/hive/tickets/${encodeURIComponent(this.props.router.attributes.id)}/export`, download: true }, translate('yiggle_hive.tickets.doors.download')))));
  }
}

export default withHelp(SalesView, function () {
  return { backButton: { onClick: () => this.props.router.navigate(LIST_VIEW) } };
});
