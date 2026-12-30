import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { FieldLabel, Hint, SwitchRow, TextInput } from '../../shared/ui';
import styles from '../Tickets.scss';
import { minuteOf, numberOf } from './eventModel';
import ProductsField from './ProductsField';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.tickets.event.${key}`, parameters);

/** What most tickets do without: when it is sold, how long it is valid, and whether it is an extra. */
export default function KindMore({ id, kind, hasShop, change, onExtra }) {
  const input = (key, hint, label, values) => h('div', { className: styles.field },
    h(FieldLabel, { htmlFor: `${id}-${key}` }, label),
    h(TextInput, { id: `${id}-${key}`, 'aria-describedby': `${id}-${key}-hint`, ...values }),
    h(Hint, { id: `${id}-${key}-hint` }, hint));
  const flag = (key, hint, label, set = (value) => change({ [key]: value })) => h('div', { className: styles.field },
    h(SwitchRow, { id: `${id}-${key}`, label, describedBy: `${id}-${key}-hint`, checked: kind[key], onChange: set }),
    h(Hint, { id: `${id}-${key}-hint` }, hint));
  const moment = (key, hint, label) => input(key, hint, label, { type: 'datetime-local', value: minuteOf(kind[key]), onChange: ({ target }) => change({ [key]: target.value || null }) });

  return h('details', null,
    h('summary', { className: styles.summary }, t('more')),
    h('div', { className: styles.fields },
      input('description', t('kind_description_text'), t('kind_description'), { value: kind.description, maxLength: 190, onChange: ({ target }) => change({ description: target.value }) }),
      moment('saleFrom', t('kind_from_text'), t('kind_from')),
      moment('saleUntil', t('kind_until_text'), t('kind_until')),
      input('daysValid', t('kind_days_text'), t('kind_days'), { type: 'number', min: 1, value: kind.daysValid ?? '', onChange: ({ target }) => change({ daysValid: numberOf(target.value) }) }),
      flag('onSale', t('kind_on_sale_text'), t('kind_on_sale')),
      flag('extra', t('kind_extra_text'), t('kind_extra'), onExtra),
      kind.extra && flag('needsTicket', t('kind_needs_text'), t('kind_needs'))),
    hasShop && h(ProductsField, { id: `${id}-products`, skus: kind.skus, onChange: (skus) => change({ skus }) }));
}
