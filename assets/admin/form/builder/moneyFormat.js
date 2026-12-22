// What a money setting shows and stores. Free of React and Sulu, so node tests cover it.

/**
 * The builder passes the currency itself; a settings screen names the field that holds it (`currency_field`).
 * `valueAt` reads another value of the same form by its path.
 */
export function moneyFormat(schemaOptions, valueAt, systemLocale) {
  const currencyField = schemaOptions?.currency_field?.value;
  const currency = schemaOptions?.currency?.value ?? (typeof currencyField === 'string' ? valueAt(`/${currencyField}`) : undefined);
  const locale = schemaOptions?.locale?.value ?? systemLocale;

  return {
    currency: typeof currency === 'string' ? currency : undefined,
    locale: typeof locale === 'string' && locale !== '' ? locale : undefined,
  };
}

/** An emptied field stores null, so the save clears the amount instead of leaving it out. */
export const storedAmount = (amount) => (amount === undefined ? null : amount);
