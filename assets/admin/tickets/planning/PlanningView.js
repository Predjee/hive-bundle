import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { withHelp } from '../../shared/help';
import { interfaceLocale } from '../../shared/interfaceLocale';
import { dateText, shortMoment } from '../../shared/moments';
import { getJson, sendForJson } from '../../shared/request';
import { Button, Card, ConsequenceDialog, EmptyState, ListFrame, Note, PillChoices } from '../../shared/ui';
import EventTabs from '../EventTabs';
import tickets from '../Tickets.scss';
import styles from './Planning.scss';
import { addDays, daysOf, mondayOf, newPeriod, onlyThisWeek, ruleOn, usualWeek, weekOf, withoutRule, withRule } from './planModel';
import CrowdCard from './CrowdCard';
import RuleForm from './RuleForm';
import RulesList from './RulesList';
import TimeDialog from './TimeDialog';
import WeekGrid from './WeekGrid';
import YearStrip from './YearStrip';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.plan.${key}`, parameters);

const LIST_VIEW = 'yiggle_hive.tickets';
const EVENT_VIEW = 'yiggle_hive.tickets.event';
const NEWS_VIEW = 'yiggle_hive.tickets.news';

/** When people can come: the usual week, and what is different in a season, a week or on one day. */
class PlanningView extends React.Component {
  state = { plan: null, part: null, first: null, monday: null, times: [], editing: null, opened: null, removing: null, error: null };

  componentDidMount() {
    this.load(null);
  }

  componentWillUnmount() {
    this.gone = true;
  }

  get url() {
    return `/admin/api/hive/ticket-events/${encodeURIComponent(this.props.router.attributes.id)}`;
  }

  fail = (error) => !this.gone && this.setState({ error: error.message || translate('yiggle_hive.admin.request_failed') });

  /** Without a part, the first that has times. */
  load = (part) => getJson(`${this.url}/plan${part === null ? '' : `?part=${part}`}`).then((plan) => {
    const [target] = plan.targets;
    if (part === null && target && target.part !== null) {
      return this.load(target.part);
    }
    if (!this.gone) {
      const monday = this.state.monday ?? mondayOf(plan.today);
      this.setState({ plan, part, monday, first: this.state.first ?? monday, error: null }, () => this.choose(monday));
    }

    return plan;
  }).catch(this.fail);

  choose = (monday) => {
    this.setState({ monday });

    return getJson(`${this.url}/times?from=${monday}&until=${addDays(monday, 6)}`).then(({ times }) => !this.gone && this.state.monday === monday && this.setState(({ part }) => ({ times: times.filter((time) => time.part === part) })), this.fail);
  };

  save = (rules, crowd = this.state.plan.crowd) => sendForJson('PUT', `${this.url}/plan${this.state.part === null ? '' : `?part=${this.state.part}`}`, { rules, crowd }).then((plan) => {
    snackbarStore.add({ type: 'success', text: t('saved') }, 3000);
    if (!this.gone) {
      this.setState({ plan: { ...this.state.plan, ...plan }, editing: null, removing: null, error: null });
      this.choose(this.state.monday);
    }
  });

  saveTime = (time, values) => sendForJson('PUT', `${this.url}/times/${time.id}`, values).then(() => {
    this.setState({ opened: null });
    this.load(this.state.part);
  });

  tell = (time) => this.props.router.navigate(NEWS_VIEW, { id: this.props.router.attributes.id, time: time.id, day: time.from.slice(0, 10) });

  remove = () => this.save(withoutRule(this.state.plan.rules, this.state.removing.id)).catch((error) => {
    this.setState({ removing: null });
    this.fail(error);
  });

  renderWeek() {
    const { plan, monday, times } = this.state;
    const week = weekOf(plan.rules, monday);
    const name = t('week', { number: week.number });
    const names = [...new Set(daysOf(monday).map((day) => ruleOn(plan.rules, day)))].filter(Boolean).map((rule) => (rule.usual ? t('usual') : rule.name));

    return h(Card, { as: 'section', className: styles.main },
      h('div', { className: styles.head },
        h('div', null,
          h('h3', { className: styles.title }, `${name}, ${dateText(monday, interfaceLocale())} – ${dateText(addDays(monday, 6), interfaceLocale())}`),
          h('p', { className: tickets.sub }, names.length === 0 ? t('nothing') : t('follows', { name: names.join(', ') }))),
        h('span', { className: styles.presses },
          h(Button, { small: true, iconOnly: true, icon: 'chevronLeft', onClick: () => this.choose(addDays(monday, -7)) }, t('week_before')),
          h(Button, { small: true, iconOnly: true, icon: 'chevronRight', onClick: () => this.choose(addDays(monday, 7)) }, t('week_after')))),
      h(WeekGrid, { rules: plan.rules, monday, times, currency: plan.currency, onOpen: (opened) => this.setState({ opened }) }),
      h('p', { className: tickets.presses },
        h(Button, { variant: 'primary', onClick: () => this.setState({ editing: onlyThisWeek(plan.rules, monday, name) }) }, t('only_this_week')),
        week.rule !== null && h(Button, { onClick: () => this.setState({ editing: week.rule }) }, t('change_name', { name: week.rule.usual ? t('usual') : week.rule.name }))));
  }

  renderOutside({ outside }) {
    return outside.length > 0 && h(Note, { tone: 'attention' },
      h('p', { className: tickets.text }, t('outside')),
      h('ul', { className: tickets.list }, outside.map((time) => h('li', { key: time.id, className: tickets.person },
        h('span', { className: tickets.what }, `${shortMoment(time.from, interfaceLocale())}: ${t('taken', { taken: time.taken })}`),
        h(Button, { small: true, icon: 'mail', onClick: () => this.tell(time) }, translate('yiggle_hive.tickets.event.times_tell'))))));
  }

  renderDialogs() {
    const { plan, part, editing, opened, removing } = this.state;

    return h(React.Fragment, null,
      editing !== null && h(RuleForm, { key: editing.id, rule: editing, title: editing.usual ? t('usual') : editing.name || t('add'), currency: plan.currency, costsMore: part === null, onSave: (rule) => this.save(withRule(plan.rules, rule)), onClose: () => this.setState({ editing: null }) }),
      opened !== null && h(TimeDialog, { key: opened.id, time: opened, currency: plan.currency, onSave: this.saveTime, onTell: () => this.tell(opened), onClose: () => this.setState({ opened: null }) }),
      h(ConsequenceDialog, { open: removing !== null, title: t('remove', { name: removing?.name ?? '' }), consequences: [t('remove_text')], action: translate('yiggle_hive.tickets.event.remove'), cancelText: translate('yiggle_hive.tickets.event.cancel'), errorText: translate('yiggle_hive.admin.request_failed'), onConfirm: this.remove, onCancel: () => this.setState({ removing: null }) }));
  }

  renderPlan() {
    const { plan, part, first, monday } = this.state;
    if (plan.targets.length === 0) {
      return h(EmptyState, { title: t('no_times'), text: t('no_times_text'), action: h(Button, { onClick: () => this.props.router.navigate(EVENT_VIEW, { id: this.props.router.attributes.id }) }, t('to_tickets')) });
    }

    return h(React.Fragment, null,
      plan.targets.length > 1 && h(PillChoices, { name: 'hive-plan-part', legend: t('for'), value: part, choices: plan.targets.map((target) => ({ value: target.part, label: target.name ?? t('for_event') })), onChange: this.load }),
      this.renderOutside(plan),
      plan.rules.length === 0
        ? h(EmptyState, { title: t('start'), text: t('start_text'), action: h(Button, { variant: 'primary', onClick: () => this.setState({ editing: usualWeek() }) }, t('start_usual')) })
        : h(React.Fragment, null,
          h(Card, null, h(YearStrip, { rules: plan.rules, first, chosen: monday, onChoose: this.choose, onMove: (to) => this.setState({ first: to }) })),
          h('div', { className: styles.columns },
            this.renderWeek(),
            h(RulesList, { rules: plan.rules, currency: plan.currency, onChange: (editing) => this.setState({ editing }), onRemove: (removing) => this.setState({ removing }), onAdd: () => this.setState({ editing: newPeriod(plan.rules, monday, addDays(monday, 6)) }) })),
          h(CrowdCard, { key: part, crowd: plan.crowd, onSave: (crowd) => this.save(plan.rules, crowd) })));
  }

  render() {
    const { plan, error } = this.state;
    if (plan === null) {
      return error === null ? h(Loader) : h(ListFrame, null, h(Note, { tone: 'attention' }, error));
    }

    return h(ListFrame, { wide: true }, h('div', { className: tickets.stack },
      h('h2', { className: tickets.title }, plan.title),
      h(EventTabs, { router: this.props.router }),
      error !== null && h(Note, { tone: 'attention' }, error),
      this.renderPlan()),
    this.renderDialogs());
  }
}

export default withHelp(PlanningView, function () {
  return { backButton: { onClick: () => this.props.router.navigate(LIST_VIEW) } };
});
