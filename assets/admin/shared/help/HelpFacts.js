import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button } from '../ui';
import { closeHelp } from './helpPanelState';
import styles from './HelpPanel.scss';

const h = React.createElement;

function Fact({ fact, router }) {
  return h('li', { className: styles.fact },
    fact.swatch ? h('span', { className: styles.swatch, style: { '--hive-sample': fact.swatch }, 'aria-hidden': 'true' }) : null,
    h('div', null,
      h('p', { className: styles.factText }, translate(fact.key, fact.parameters)),
      fact.link && router
        ? h(Button, {
          small: true,
          skin: 'secondary',
          onClick: () => {
            closeHelp();
            router.navigate(fact.link.view, fact.link.attributes);
          },
        }, translate(fact.link.label))
        : null));
}

/** What the screen is connected to, then the written explanations. */
export default function HelpFacts({ facts, topics, router }) {
  return h(React.Fragment, null,
    facts.length > 0
      ? h('section', { className: styles.part },
        h('h3', { className: styles.heading }, translate('yiggle_hive.help.connected')),
        h('ul', { className: styles.facts }, facts.map((fact) => h(Fact, { key: fact.key, fact, router }))))
      : null,
    topics.map((topic) => h('section', { key: topic.title, className: styles.part },
      h('h3', { className: styles.heading }, translate(topic.title)),
      h('ol', { className: styles.steps }, topic.steps.map((step) => h('li', { key: step }, translate(step)))))));
}
