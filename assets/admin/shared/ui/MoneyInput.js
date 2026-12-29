import React from 'react';
import AffixInput from './AffixInput';
import { amountText, currencyAffix, parseAmount } from './money';

const h = React.createElement;

/**
 * Accepts a comma or a dot as decimal mark and reports a number, or undefined when emptied; text that is no amount
 * stays visible, marked invalid, until fixed.
 */
export default class MoneyInput extends React.Component {
  state = { draft: null };

  handleChange = (event) => {
    const draft = event.target.value;
    const amount = parseAmount(draft);
    this.setState({ draft });
    if (amount !== null) {
      this.props.onChange(amount);
    }
  };

  handleBlur = () => {
    if (parseAmount(this.state.draft) !== null) {
      this.setState({ draft: null });
    }
    this.props.onBlur?.();
  };

  render() {
    const { id, value, currency, locale, invalid = false, disabled = false, label, describedBy } = this.props;
    const { draft } = this.state;
    const affix = currencyAffix(currency, locale);
    const unreadable = draft !== null && parseAmount(draft) === null;

    return h(AffixInput, {
      id,
      affix: affix?.symbol ?? null,
      after: affix?.after ?? false,
      type: 'text',
      inputMode: affix?.digits === 0 ? 'numeric' : 'decimal',
      autoComplete: 'off',
      value: draft ?? amountText(value, locale, affix?.digits ?? 2),
      disabled,
      'aria-invalid': invalid || unreadable ? 'true' : undefined,
      'aria-label': label,
      'aria-describedby': describedBy,
      onChange: this.handleChange,
      onBlur: this.handleBlur,
    });
  }
}
