import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Note } from '../ui';
import { closeHelp, helpPanel } from './helpPanelState';
import { factsOf, helpUrl, introOf, topicsOf } from './helpModel';
import HelpFacts from './HelpFacts';
import styles from './HelpPanel.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.help.${key}`, parameters);
const TITLE_ID = 'yh-help-title';

/** Beside the screen, not over it: the editor reads and works at once. Escape closes it and focus goes back. */
class HelpPanel extends React.Component {
  state = { answer: null, failed: false };

  title = React.createRef();

  componentDidMount() {
    this.title.current?.focus();
    document.addEventListener('keydown', this.onKey);
    fetch(helpUrl(this.props.view, this.props.router?.attributes), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
      .then((answer) => this.setState({ answer }))
      .catch(() => this.setState({ failed: true }));
  }

  componentWillUnmount() {
    document.removeEventListener('keydown', this.onKey);
  }

  onKey = (event) => {
    if (event.key === 'Escape') {
      closeHelp();
    }
  };

  render() {
    const { outline, onJump, router } = this.props;
    const { answer, failed } = this.state;

    return h('aside', { className: styles.panel, 'aria-labelledby': TITLE_ID },
      h('div', { className: styles.header },
        h('h2', { id: TITLE_ID, ref: this.title, tabIndex: -1, className: styles.title }, t('title')),
        h(Button, { small: true, variant: 'ghost', icon: 'x', onClick: closeHelp }, t('close'))),
      introOf(answer, translate) === null ? null : h('p', { className: styles.intro }, introOf(answer, translate)),
      outline?.length > 0
        ? h('section', { className: styles.part },
          h('h3', { className: styles.heading }, t('on_this_screen')),
          h('ul', { className: styles.outline }, outline.map((entry) => h('li', { key: entry.id },
            h('button', { type: 'button', className: styles.jump, onClick: () => onJump(entry.id) }, entry.title),
            entry.help ? h('p', { className: styles.lead }, entry.help) : null))))
        : null,
      failed ? h(Note, { tone: 'attention' }, t('load_failed')) : null,
      answer ? h(HelpFacts, { facts: factsOf(answer), topics: topicsOf(answer), router }) : null);
  }
}

/** Rendered by the Help toolbar action of every screen; shows only for the screen whose help is open. */
function OpenHelpPanel({ view, ...props }) {
  return helpPanel.view === view ? h(HelpPanel, { view, ...props }) : null;
}

export default observer(OpenHelpPanel);
