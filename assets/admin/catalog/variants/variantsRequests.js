import { getJson, sendForJson } from '../../shared/request';

const endpoint = (productId, suffix = '') => `/admin/api/hive/catalog/products/${encodeURIComponent(productId)}/variants${suffix}`;

export const loadVariants = (productId, locale) => getJson(`${endpoint(productId)}?locale=${encodeURIComponent(locale)}`);

export const generateVariants = (productId, locale, axes, skuPattern) =>
  sendForJson('POST', `${endpoint(productId, '/generate')}?locale=${encodeURIComponent(locale)}`, { axes, skuPattern });

/** The article numbers the first new variants would get, and the saved model number they start from. */
export const exampleSkus = (productId, combinations, skuPattern) =>
  sendForJson('POST', endpoint(productId, '/examples'), { combinations, skuPattern });
