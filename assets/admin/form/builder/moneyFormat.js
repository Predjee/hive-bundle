// What a money setting shows and stores. Free of React and Sulu, so node tests cover it.

/** The path of the form value that holds the currency on a settings screen (`currency_field`), or null. */
export function currencyPath(schemaOptions) {
  const currencyField = schemaOptions?.currency_field?.value;

  return typeof currencyField === 'string' ? `/${currencyField}` : null;
}

/**
 * The builder passes the currency itself; on a settings screen it is the value at currencyPath(), read by the caller.
 * A value, not a reader: a production build inlined a reader into this function and mangled it.
 */
export function moneyFormat(schemaOptions, formCurrency, systemLocale) {
  const currency = schemaOptions?.currency?.value ?? formCurrency;
  const locale = schemaOptions?.locale?.value ?? systemLocale;

  return {
    currency: typeof currency === 'string' ? currency : undefined,
    locale: typeof locale === 'string' && locale !== '' ? locale : undefined,
  };
}

/** An emptied field stores null, so the save clears the amount instead of leaving it out. */
export const storedAmount = (amount) => (amount === undefined ? null : amount);
