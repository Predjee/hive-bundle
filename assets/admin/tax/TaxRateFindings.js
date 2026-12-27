import React from 'react';
import { Button, Note } from '../shared/ui';
import { interfaceDate } from '../shared/interfaceLocale';
import classes from './TaxRatesField.scss';
import { categoryLabel, countryName, t } from './taxRateText';

const h = React.createElement;

const findingText = (finding) => t(`finding.${finding.kind}`, {
  country: countryName(finding.country),
  category: categoryLabel(finding.category),
  official: finding.official.map((rate) => `${rate}%`).join(', '),
  yours: finding.yours === null ? t('finding_none') : `${finding.yours}%`,
  date: interfaceDate(finding.appliesOn),
});

/** Where the shop's rates differ from the official ones, each with a way to take the official rate over. */
export default function TaxRateFindings({ findings, editable, adding, onTakeOver }) {
  if (findings.length === 0) {
    return null;
  }

  return h('div', { role: 'region', 'aria-label': t('findings_title') },
    h('p', { className: classes.help }, t('findings_info')),
    h('ul', { className: classes.findings }, findings.map((finding) => h('li', { key: `${finding.country}-${finding.category}-${finding.kind}-${finding.appliesOn}` },
      h(Note, { tone: 'attention' },
        h('span', { className: classes.finding },
          h('span', { className: classes.findingText }, findingText(finding)),
          editable && finding.canBeAdded
            ? h(Button, {
              small: true,
              disabled: adding,
              'aria-label': t('finding_add_label', { category: categoryLabel(finding.category), country: countryName(finding.country), rate: finding.official[0] }),
              onClick: () => onTakeOver(finding),
            }, t('finding_add'))
            : null))))));
}
