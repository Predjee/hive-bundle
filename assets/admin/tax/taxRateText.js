import { userStore } from 'sulu-admin-bundle/stores';
import { translate } from 'sulu-admin-bundle/utils';
import { regionName } from './taxRates';

const KEY = 'yiggle_hive.commerce.shop_settings.tax_rates.';

export const t = (key, parameters) => translate(KEY + key, parameters);

export const categoryLabel = (category) => translate(`yiggle_hive.form.field.tax.${category}`);

/** In the language of the admin, as the heading around it. */
export const countryName = (code) => regionName(code, userStore.systemLocale);
