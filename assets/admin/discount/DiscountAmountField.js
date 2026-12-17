import React from 'react';
import { observer } from 'mobx-react';
import { userStore } from 'sulu-admin-bundle/stores';
import { translate } from 'sulu-admin-bundle/utils';
import { AffixInput, FieldLabel, MoneyInput } from '../shared/ui';
import { parseAmount } from '../shared/ui/money';

const h = React.createElement;
const LABEL = 'yiggle_hive.commerce.discount_codes.';

const amountOf = (value) => (typeof value === 'number' ? value : parseAmount(value) ?? undefined);

/**
 * Suffixed after the kind chosen beside it: `%`, or the currency symbol the server passes when every form taking codes
 * charges in one currency.
 */
function DiscountAmountField({ dataPath, disabled, error, formInspector, onChange, onFinish, schemaOptions, value }) {
  const id = dataPath;
  const percentage = formInspector.getValueByPath('/type') !== 'fixed';
  const label = h(FieldLabel, { htmlFor: id },
    translate(LABEL + (percentage ? 'amount_percentage' : 'amount_fixed')), ' *');

  if (!percentage) {
    return h(React.Fragment, null, label, h(MoneyInput, {
      id,
      value: amountOf(value),
      currency: schemaOptions?.currency?.value,
      locale: userStore.systemLocale || undefined,
      invalid: !!error,
      disabled: !!disabled,
      onChange,
      onBlur: onFinish,
    }));
  }

  return h(React.Fragment, null, label, h(AffixInput, {
    id,
    affix: '%',
    after: true,
    type: 'number',
    inputMode: 'numeric',
    min: 1,
    max: 100,
    step: 1,
    value: amountOf(value) ?? '',
    disabled: !!disabled,
    'aria-invalid': error ? 'true' : undefined,
    onChange: (event) => onChange(event.target.value === '' ? undefined : Number(event.target.value)),
    onBlur: onFinish,
  }));
}

export default observer(DiscountAmountField);
