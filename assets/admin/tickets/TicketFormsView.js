import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../shared/help';
import { interfaceLocale } from '../shared/interfaceLocale';
import { shortMoment } from '../shared/moments';
import { getJson } from '../shared/request';
import { Button, Card, EmptyState, ListFrame, Note } from '../shared/ui';
import styles from './Tickets.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.${key}`, parameters);

const DOOR_VIEW = 'yiggle_hive.tickets.door';

const RULES = { once: 'yiggle_hive.tickets.form.rule_once', daily: 'yiggle_hive.tickets.form.rule_daily', always: 'yiggle_hive.tickets.form.rule_always' };

/** What there are tickets for. */
class TicketFormsView extends React.Component {
  state = { forms: null, error: null };

  componentDidMount() {
    this.load();
  }

  componentWillUnmount() {
    this.gone = true;
  }

  load = () => getJson('/admin/api/hive/tickets').then(({ forms }) => !this.gone && this.setState({ forms, error: null }), (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') }));

  renderForm = (form) => h('li', { key: form.id, className: styles.person },
    h('span', { className: styles.what },
      h('strong', null, form.title),
      h('span', { className: styles.sub }, [translate(RULES[form.rule]), form.from && shortMoment(form.from, interfaceLocale()), form.rule === 'once' ? t('door.counter', { in: form.in, all: form.made }) : t('door.counter_today', { in: form.in, all: form.made })].filter(Boolean).join(' · '))),
    h(Button, { variant: 'primary', onClick: () => this.props.router.navigate(DOOR_VIEW, { id: form.id }) }, t('open')));

  render() {
    const { forms, error } = this.state;
    if (error !== null) {
      return h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }
    if (forms === null) {
      return h(Loader);
    }

    return h(ListFrame, null, forms.length === 0
      ? h(EmptyState, { title: t('nothing'), text: t('nothing_text') })
      : h(Card, null, h('ul', { className: styles.list }, forms.map(this.renderForm))));
  }
}

export default withHelp(TicketFormsView, function () {
  return { items: [{ type: 'button', label: t('refresh'), icon: 'su-sync', onClick: this.load }] };
});
