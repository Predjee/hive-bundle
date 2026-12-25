import React, { useEffect, useState } from 'react';
import { autorun } from 'mobx';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, FieldLabel, Hint, Note, PillChoices, TextInput } from '../../shared/ui';
import { createRights, offerChoice } from '../fields/createRequests';
import { exampleSkus, generateVariants, loadVariants } from './variantsRequests';
import { generationCount, inAxisOrder, newCombinations } from './variantsModel';
import styles from './VariantMaker.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.variants.${key}`, parameters);

function NewValue({ axis, onAdd }) {
  const [text, setText] = useState('');
  const add = () => text.trim() !== '' && onAdd(axis, text.trim()).then(() => setText(''));

  return h('div', { className: styles.newValue },
    h(TextInput, {
      id: `hive-new-value-${axis.code}`,
      value: text,
      'aria-label': t('new_value', { axis: axis.label }),
      placeholder: t('new_value', { axis: axis.label }),
      onChange: (event) => setText(event.target.value),
      onKeyDown: (event) => event.key === 'Enter' && (event.preventDefault(), add()),
    }),
    h(Button, { small: true, icon: 'plus', disabled: text.trim() === '', onClick: add }, t('add_value')));
}

function useVariants(productId, locale) {
  const [data, setData] = useState(null);
  const [error, setError] = useState(null);
  const run = (request) => request.then(setData).catch((failure) => setError(failure.message || translate('yiggle_hive.admin.request_failed')));
  useEffect(() => {
    run(loadVariants(productId, locale));
  }, [productId, locale]);

  return { data, setData, error, setError, run };
}

const EXAMPLES = 3;

const EXAMPLE_DELAY_MS = 250;

/** The article numbers the first new variants would get, asked again a moment after the choice or pattern changes. */
function useExamples(productId, data, chosen, pattern) {
  const [examples, setExamples] = useState(null);
  const combinations = data ? newCombinations(data.axes, chosen, data.variants, EXAMPLES) : [];
  const key = JSON.stringify([combinations, pattern]);
  useEffect(() => {
    if (combinations.length === 0) {
      setExamples(null);

      return undefined;
    }
    let current = true;
    const timer = window.setTimeout(() => exampleSkus(productId, combinations, pattern)
      .then((answer) => current && setExamples(answer))
      .catch(() => current && setExamples(null)), EXAMPLE_DELAY_MS);

    return () => {
      current = false;
      window.clearTimeout(timer);
    };
  }, [productId, key]);

  return examples;
}

function ExampleLine({ examples }) {
  if (!examples || examples.examples.length === 0) {
    return null;
  }

  return h(Hint, null,
    t('examples', { examples: examples.examples.join(', ') }),
    examples.modelNumber ? null : ` ${t('no_model_number')}`);
}

/**
 * On a product's page: tick the values per axis, or add one that is missing, and make the variants that do not exist
 * yet. The page reloads them, so it asks to save other changes first.
 */
export default function VariantMaker(props) {
  return props.disabled ? null : h(Maker, props);
}

function Maker({ formInspector }) {
  const locale = formInspector?.locale?.get?.() ?? document.documentElement.lang;
  const productId = formInspector?.id;
  const formStore = formInspector?.formStore;
  const { data, setData, error, run } = useVariants(productId, locale);
  const [chosen, setChosen] = useState({});
  const [pattern, setPattern] = useState('');
  const [canAdd, setCanAdd] = useState(false);
  const examples = useExamples(productId, data, chosen, pattern);
  const [dirty, setDirty] = useState(false);
  // The form's unsaved state changes outside this field, so it is followed instead of read once.
  useEffect(() => autorun(() => setDirty(formStore?.dirty === true)), [formStore]);
  useEffect(() => {
    createRights().then((rights) => setCanAdd(rights.choices === true));
  }, []);
  if (!data) {
    return error ? h(Note, { tone: 'attention' }, error) : null;
  }
  const count = generationCount(data.axes, chosen, data.variants);
  const addValue = (axis, label) => offerChoice(axis.property, label, locale).then((choice) => {
    const value = { id: choice.value, code: choice.value, label: choice.label };
    setData({ ...data, axes: data.axes.map((one) => (one.code === axis.code ? { ...one, values: [...one.values.filter((v) => v.id !== value.id), value] } : one)) });
  });
  const make = () => run(generateVariants(productId, locale, chosen, pattern).then((next) => {
    setChosen({});
    formStore?.resourceStore?.load?.();

    return next;
  }));

  return h('div', { className: styles.maker },
    data.axes.map((axis) => h('div', { key: axis.code, className: styles.axis },
      h(PillChoices, {
        name: `axis-${axis.code}`,
        legend: axis.label,
        multiple: true,
        choices: axis.values.map((value) => ({ value: value.code, label: value.label })),
        value: chosen[axis.code] ?? [],
        onChange: (codes) => setChosen(inAxisOrder(axis, { ...chosen, [axis.code]: codes })),
      }),
      canAdd ? h(NewValue, { axis, onAdd: addValue }) : null)),
    h(FieldLabel, { htmlFor: 'variant-sku-pattern' }, t('sku_pattern')),
    h(TextInput, { id: 'variant-sku-pattern', value: pattern, placeholder: '{sku}-{axes}', onChange: (event) => setPattern(event.target.value) }),
    h(Hint, null, t('sku_pattern_help')),
    h(ExampleLine, { examples }),
    h('div', { className: styles.footer },
      h('span', null, dirty ? t('save_first') : t('count', { made: count.made, existing: count.existing })),
      h(Button, { variant: 'primary', disabled: dirty || count.made === 0, onClick: make }, t('make', { count: count.made }))));
}
