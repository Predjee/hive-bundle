import React from 'react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Card, DashboardFrame, EmptyState, FullWidth, PillChoices, SectionHeader } from '../../shared/ui';
import { withHelp } from '../../shared/help';
import { getJson } from '../../shared/request';
import { interfaceNumber } from '../../shared/interfaceLocale';
import { PERIODS, percent, resultsUrl, stepsOf } from './resultsModel';
import classes from './AnswerResults.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.results.${key}`, parameters);

const PERIOD_LABELS = {
  0: () => t('period_all'),
  7: () => t('period_week'),
  30: () => t('period_month'),
  365: () => t('period_year'),
};

/** The words and numbers say it all; the bar only shows it. */
function Bars({ question }) {
  return h('ul', { className: classes.bars }, question.bars.map((bar, index) => {
    const share = percent(bar.count, question.answered);

    return h('li', { key: index, className: classes.bar },
      h('span', { className: classes.label }, bar.label),
      h('span', { className: classes.count }, t('share', { count: bar.count, percent: share })),
      h('span', { className: classes.track, 'aria-hidden': true }, h('span', { className: classes.fill, style: { '--hive-share': `${share}%` } })));
  }));
}

/** Of a mark the bars already show the lowest and the highest. */
function Facts({ numbers, recommendation, bars }) {
  const facts = [
    recommendation === null ? null : [t('recommendation'), interfaceNumber(recommendation)],
    [t('average'), interfaceNumber(numbers.average)],
    bars.length > 0 ? null : [t('lowest'), interfaceNumber(numbers.lowest)],
    bars.length > 0 ? null : [t('highest'), interfaceNumber(numbers.highest)],
  ].filter(Boolean);

  return h('dl', { className: classes.facts }, facts.map(([name, value]) => h('div', { key: name }, h('dt', null, name), h('dd', null, value))));
}

function Question({ question }) {
  return h(Card, null,
    h(SectionHeader, { title: question.label }),
    h('p', { className: classes.muted }, t('answered', { count: question.answered })),
    question.numbers ? h(Facts, question) : null,
    question.answered > 0 && question.bars.length > 0 ? h(Bars, { question }) : null,
    question.texts.length > 0
      ? h('ul', { className: classes.texts, 'aria-label': t('newest') }, question.texts.map((text, index) => h('li', { key: index }, text)))
      : null);
}

/** What everybody answered, added up per question. */
class AnswerResults extends React.Component {
  state = { days: 0, data: null, failed: false };

  componentDidMount() {
    this.load(0);
  }

  componentWillUnmount() {
    this.gone = true;
  }

  load = (days) => {
    this.setState({ days, failed: false });
    const isCurrent = () => !this.gone && this.state.days === days;
    getJson(resultsUrl(this.props.router.attributes.id, days))
      .then((data) => isCurrent() && this.setState({ data }))
      .catch(() => isCurrent() && this.setState({ failed: true }));
  };

  renderSteps(data) {
    if (data.submissions === 0) {
      return h(FullWidth, null, h(Card, null, h(EmptyState, { title: t('empty_title'), text: t(this.state.days > 0 ? 'empty_period' : 'empty_text') })));
    }

    return stepsOf(data.questions).map((step, index) => h(React.Fragment, { key: index },
      h(FullWidth, null, h('h2', { className: classes.step }, step.title)),
      step.questions.map((question) => h(Question, { key: question.key, question }))));
  }

  render() {
    const { data, days, failed } = this.state;
    if (failed) {
      return h('p', { role: 'alert', className: classes.error }, t('load_error'));
    }

    return h(DashboardFrame, { 'data-hive-screen': 'results' },
      h(FullWidth, null, h('div', { className: classes.head },
        h('p', { className: classes.total, role: 'status' }, data ? t('total', { count: data.submissions }) : ''),
        h(PillChoices, {
          name: 'hive-results-period',
          legend: t('period'),
          hideLegend: true,
          value: days,
          choices: PERIODS.map((value) => ({ value, label: PERIOD_LABELS[value]() })),
          onChange: this.load,
        }))),
      data ? this.renderSteps(data) : h(Loader));
  }
}

export default withHelp(AnswerResults, function () {
  return { items: [] };
});
