import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../../shared/request';
import { Button, Card, Hint, Note, PillChoices, SectionHeader } from '../../shared/ui';
import styles from '../Tickets.scss';
import { usesTimes } from './eventModel';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

const listName = (key, event) => `“${translate(key).replace('%event%', event.title)}”`;

const HOW = { counts: ['yiggle_hive.tickets.event.offer_counts', 'yiggle_hive.tickets.event.offer_counts_text'], people: ['yiggle_hive.tickets.event.offer_people', 'yiggle_hive.tickets.event.offer_people_text'] };

/** How the tickets get on the website: a form made for this event, or the names of the lists for a form somebody has. */
export default class OfferCard extends React.Component {
  state = { how: 'counts', busy: false, error: null };

  make = () => {
    const { event, onMade } = this.props;
    this.setState({ busy: true, error: null });
    sendForJson('POST', '/admin/api/hive/forms', { title: event.title, template: `tickets:${event.id}:${this.state.how}` }).then(onMade, (error) => this.setState({ busy: false, error: error.message || translate('yiggle_hive.admin.request_failed') }));
  };

  renderMaking() {
    const { how, busy, error } = this.state;

    return h('div', { className: styles.stack },
      h(PillChoices, { name: 'hive-event-offer', legend: t('offer_how'), value: how, onChange: (value) => this.setState({ how: value }), choices: Object.entries(HOW).map(([value, [label]]) => ({ value, label: translate(label) })) }),
      h(Hint, null, translate(HOW[how][1])),
      error !== null && h(Note, { tone: 'attention' }, error),
      h('div', null, h(Button, { variant: 'primary', disabled: busy || this.props.disabled, onClick: this.make }, t('offer_make'))),
      this.props.disabled && h(Hint, null, t('offer_save_first')));
  }

  render() {
    const { event, makesForms } = this.props;

    return h(Card, { as: 'section' },
      h(SectionHeader, { title: t('offer') }),
      makesForms && this.renderMaking(),
      h('details', { className: styles.more, open: !makesForms },
        h('summary', null, t('offer_own')),
        h('p', null, t('offer_text', { list: listName('yiggle_hive.tickets.list.kinds', event) })),
        usesTimes(event) && h('p', null, t('offer_times', { list: listName('yiggle_hive.tickets.list.times', event) }))));
  }
}
