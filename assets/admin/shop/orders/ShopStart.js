import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Icon, VisuallyHidden } from '../../shared/ui';
import styles from './ShopStart.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.shop.start.${key}`);

/** What to do before the first order can come in, while there is none; each step opens where it is done. */
export default function ShopStart({ steps, productsUrl, onOpen }) {
  const next = steps.find((step) => !step.done);

  return h('section', { className: styles.start, 'aria-labelledby': 'hive-shop-start' },
    h('h2', { id: 'hive-shop-start', className: styles.title }, t(next ? 'title' : 'ready')),
    h('p', { className: styles.text }, t(next ? 'text' : 'ready_text')),
    !next && productsUrl && h('p', { className: styles.shop }, h(Button, { variant: 'primary', href: productsUrl, target: '_blank', rel: 'noopener' }, t('visit'))),
    h('ol', { className: styles.steps }, steps.map((step, index) => h('li', { key: step.key, className: styles.step, 'data-done': step.done ? 'true' : 'false' },
      h('span', { className: styles.mark, 'aria-hidden': 'true' }, step.done ? h(Icon, { name: 'check', size: 14 }) : index + 1),
      h('span', { className: styles.what },
        h('strong', null, t(`what.${step.key}`)),
        step.done ? h(VisuallyHidden, null, ` (${t('done')})`) : h('span', null, t(`why.${step.key}`))),
      h(Button, { variant: step === next ? 'primary' : 'ghost', small: true, onClick: () => onOpen(step) }, t(step.done ? 'look' : 'open'))))));
}
