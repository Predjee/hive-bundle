import React from 'react';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, Card, ChoiceCards } from '../shared/ui';
import styles from './DiscountKindView.scss';
import { DISCOUNT_KINDS, viewOfKind } from './discountKinds';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.commerce.discount_codes.${key}`);

class DiscountKindView extends React.Component {
  state = { kind: DISCOUNT_KINDS[0] };

  next = () => {
    const { route, router } = this.props;
    router.navigate(viewOfKind(this.state.kind, route.options));
  };

  render() {
    return h('div', { className: styles.page, 'data-hive-screen': 'discount-kind' },
      h(Card, null, h('div', { className: styles.panel },
        h('h2', { className: styles.title }, t('add_first')),
        h(ChoiceCards, {
          name: 'discount-kind',
          legend: t('kind_question'),
          value: this.state.kind,
          choices: DISCOUNT_KINDS.map((kind) => ({ value: kind, label: t(`kind_${kind}`), help: t(`kind_${kind}_info`) })),
          onChange: (kind) => this.setState({ kind }),
        }),
        h('div', null, h(Button, { variant: 'primary', onClick: this.next }, t('next'))))));
  }
}

export default withToolbar(DiscountKindView, function () {
  const { route, router } = this.props;

  return {
    backButton: { onClick: () => router.navigate(route.options.backView) },
    items: [],
  };
});
