import React from 'react';
import { observer } from 'mobx-react';
import { userStore } from 'sulu-admin-bundle/stores';
import { MoneyInput } from '../../shared/ui';
import { parseAmount } from '../../shared/ui/money';
import { currencyPath, moneyFormat, storedAmount } from './moneyFormat';

function MoneySetting({ dataPath, disabled, error, formInspector, onChange, onFinish, schemaOptions, value }) {
  const path = currencyPath(schemaOptions);
  const formCurrency = path === null || !formInspector ? undefined : formInspector.getValueByPath(path);
  const { currency, locale } = moneyFormat(schemaOptions, formCurrency, userStore.systemLocale);

  return React.createElement(MoneyInput, {
    id: dataPath,
    value: typeof value === 'number' ? value : parseAmount(value) ?? undefined,
    currency,
    locale,
    invalid: !!error,
    disabled: !!disabled,
    onChange: (amount) => onChange(storedAmount(amount)),
    onBlur: onFinish,
  });
}

export default observer(MoneySetting);
