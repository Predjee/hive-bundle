import React from 'react';
import { action, extendObservable, observable } from 'mobx';
import { observer } from 'mobx-react';
import { Loader } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge, Button, Card, FieldLabel, Hint, Note, PillChoices, SectionHeader, TextInput } from '../../shared/ui';
import { axisLabel, generationCount, inAxisOrder } from './variantsModel';
import { changeVariants, generateVariants, loadVariants } from './variantsRequests';
import styles from './VariantsView.scss';
import { withHelp } from '../../shared/help';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.variants.${key}`, parameters);

/** A product's variants: make the missing combinations of chosen values, and change several at once. */
class VariantsView extends React.Component {
  constructor(props) {
    super(props);
    extendObservable(this, { data: null, chosen: {}, pattern: '', selected: [], busy: false, error: null }, { data: observable.ref, chosen: observable.ref, selected: observable.ref });
  }

  componentDidMount() {
    this.run(loadVariants(this.productId(), this.locale()));
  }

  productId = () => this.props.router.attributes.id;

  locale = () => this.props.router.attributes.locale;

  run = action((request) => {
    this.busy = true;
    this.error = null;
    request
      .then(action((data) => {
        this.data = data;
        this.selected = [];
      }))
      .catch(action((error) => {
        this.error = error.message;
      }))
      .finally(action(() => {
        this.busy = false;
      }));
  });

  generate = () => this.run(generateVariants(this.productId(), this.locale(), this.chosen, this.pattern));

  change = (change) => () => this.run(changeVariants(this.productId(), this.locale(), change, this.selected));

  chosenFor = (axis, codes) => ({ ...this.chosen, [axis.code]: codes });

  toggleVariant = action((id) => {
    this.selected = this.selected.includes(id) ? this.selected.filter((one) => one !== id) : [...this.selected, id];
  });

  render() {
    if (this.data === null) {
      return this.error ? h(Note, { tone: 'attention' }, this.error) : h(Loader);
    }
    const count = generationCount(this.data.axes, this.chosen, this.data.variants);

    return h('div', { className: styles.view },
      this.error && h(Note, { tone: 'attention' }, this.error),
      h(Card, null,
        h(SectionHeader, { title: t('generate') }),
        this.data.axes.map((axis) => h('div', { key: axis.code, className: styles.axis },
          h(PillChoices, {
            name: `axis-${axis.code}`,
            legend: axis.label,
            multiple: true,
            choices: axis.values.map((value) => ({ value: value.code, label: value.label })),
            value: this.chosen[axis.code] ?? [],
            onChange: action((codes) => {
              this.chosen = inAxisOrder(axis, this.chosenFor(axis, codes));
            }),
          }))),
        h(FieldLabel, { htmlFor: 'variant-sku-pattern' }, t('sku_pattern')),
        h(TextInput, { id: 'variant-sku-pattern', value: this.pattern, placeholder: '{sku}-{axes}', onChange: action((event) => {
          this.pattern = event.target.value;
        }) }),
        h(Hint, null, t('sku_pattern_help')),
        h('div', { className: styles.footer },
          h('span', null, t('count', { made: count.made, existing: count.existing })),
          h(Button, { variant: 'primary', disabled: this.busy || count.made === 0, onClick: this.generate }, t('make', { count: count.made })))),
      h(Card, null,
        h(SectionHeader, { title: t('variants', { count: this.data.variants.length }) }),
        h('div', { className: styles.actions },
          [['activate', t('activate')], ['deactivate', t('deactivate')], ['remove', t('remove')]].map(([change, label]) => h(Button, { key: change, small: true, variant: change === 'remove' ? 'ghost' : 'secondary', disabled: this.busy || this.selected.length === 0, onClick: this.change(change) }, label))),
        this.data.variants.length === 0
          ? h('p', { className: styles.empty }, t('empty'))
          : h('ul', { className: styles.list }, this.data.variants.map((variant) => h('li', { key: variant.id, className: styles.row },
            h('label', null,
              h('input', { type: 'checkbox', checked: this.selected.includes(variant.id), onChange: () => this.toggleVariant(variant.id) }),
              h('span', { className: styles.name }, axisLabel(this.data.axes, variant))),
            h('span', { className: styles.sku }, variant.sku ?? '–'),
            h(Badge, { tone: variant.enabled ? 'success' : 'neutral' }, t(variant.enabled ? 'active' : 'inactive')),
            h(Badge, { tone: variant.complete ? 'success' : 'warning' }, t(variant.complete ? 'complete' : 'incomplete')))))));
  }
}

export default withHelp(observer(VariantsView), () => ({ items: [] }));
