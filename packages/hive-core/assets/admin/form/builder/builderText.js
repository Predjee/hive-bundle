import React from 'react';
import { Icon } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, formatDecimalMoney } from '../../shared/ui';
import { icon, t } from './builderParts';
import { conditionPhrase } from './conditionStatus';
import { fieldBadges } from './fieldBadges';
import { memoizeLast } from './memoizeLast';
import classes from './builder.scss';

const h = React.createElement;

const numberFormat = memoizeLast((locale) => {
  try {
    return new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  } catch {
    return new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
});

const listFormat = memoizeLast((locale) => {
  try {
    return new Intl.ListFormat(locale, { type: 'disjunction' });
  } catch {
    return new Intl.ListFormat(undefined, { type: 'disjunction' });
  }
});

/** `null` when no rule is complete yet. */
export function conditionText(status, locale) {
  const phrase = conditionPhrase(status, {
    operator: (key) => translate(`yiggle_hive.form.condition.operator.${key}`),
    joiner: { all: translate('yiggle_hive.form.condition.joiner_all'), any: translate('yiggle_hive.form.condition.joiner_any') },
    list: (values) => listFormat(locale).format(values),
  });

  return phrase === null ? null : t('condition_only_if', { rules: phrase });
}

const conditionLabel = (status, locale) => (status.broken
  ? t('condition_broken')
  : (conditionText(status, locale) ?? translate('yiggle_hive.form.condition.badge')));

/** Required, price and rows read as one quiet line under the label; only a visibility rule gets a badge. */
export function factsOf(field, currency, locale) {
  const amount = (value) => formatDecimalMoney(value, currency, locale) ?? numberFormat(locale).format(value);

  return fieldBadges(field).map((fact) => {
    if (fact.kind === 'required') {
      return t('badge.required');
    }
    if (fact.kind === 'price') {
      return fact.min === fact.max
        ? t('badge.price', { amount: amount(fact.min) })
        : t('badge.price_range', { min: amount(fact.min), max: amount(fact.max) });
    }

    return t('badge.rows', { count: fact.count });
  });
}

export function conditionBadges(status, locale) {
  if (!status) {
    return null;
  }

  return h('span', { className: classes.fieldBadges },
    h(Badge, { tone: status.broken ? 'warning' : 'neutral', wrap: true },
      icon(status.broken ? 'su-exclamation-triangle' : 'su-eye'),
      conditionLabel(status, locale)));
}

export function stepConditionIcon(status, locale) {
  if (!status) {
    return null;
  }

  const label = conditionLabel(status, locale);

  return h('span', { role: 'img', 'aria-label': label, title: label, className: status.broken ? `${classes.routeMark} ${classes.routeMarkBad}` : classes.routeMark },
    h(Icon, { name: status.broken ? 'su-exclamation-triangle' : 'su-eye' }));
}
