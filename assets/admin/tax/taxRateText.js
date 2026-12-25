import { userStore } from 'sulu-admin-bundle/stores';
import { translate } from 'sulu-admin-bundle/utils';
import { regionName } from './taxRates';

const KEY = 'yiggle_hive.commerce.shop_settings.tax_rates.';

export const t = (key, parameters) => translate(KEY + key, parameters);

export const categoryLabel = (category) => translate(`yiggle_hive.form.field.tax.${category}`);

export function dateOf(iso) {
  const [year, month, day] = iso.split('-').map(Number);

  return new Date(year, month - 1, day);
}

export function formatDate(iso) {
  return dateOf(iso).toLocaleDateString(userStore.systemLocale || undefined, { dateStyle: 'medium' });
}

/** In the language of the admin, as the heading around it. */
export const countryName = (code) => regionName(code, userStore.systemLocale);
