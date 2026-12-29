import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Card, SectionHeader } from '../../shared/ui';
import { usesTimes } from './eventModel';

const h = React.createElement;

const listName = (key, event) => `“${translate(key).replace('%event%', event.title)}”`;

/** How the tickets get on the website, with the name of the list to choose there. */
export default function OfferCard({ event }) {
  return h(Card, { as: 'section' },
    h(SectionHeader, { title: translate('yiggle_hive.tickets.event.offer') }),
    h('p', null, translate('yiggle_hive.tickets.event.offer_text', { list: listName('yiggle_hive.tickets.list.kinds', event) })),
    usesTimes(event) && h('p', null, translate('yiggle_hive.tickets.event.offer_times', { list: listName('yiggle_hive.tickets.list.times', event) })));
}
