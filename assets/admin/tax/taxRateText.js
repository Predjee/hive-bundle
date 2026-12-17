import { translate } from 'sulu-admin-bundle/utils';

const KEY = 'yiggle_hive.commerce.shop_settings.tax_rates.';

export const t = (key, parameters) => translate(KEY + key, parameters);

export const categoryLabel = (category) => translate(`yiggle_hive.form.field.tax.${category}`);

export function dateOf(iso) {
  const [year, month, day] = iso.split('-').map(Number);

  return new Date(year, month - 1, day);
}

export function formatDate(iso) {
  return dateOf(iso).toLocaleDateString(undefined, { dateStyle: 'medium' });
}

export function countryName(code) {
  try {
    return new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'region' }).of(code) ?? code;
  } catch {
    return code;
  }
}
