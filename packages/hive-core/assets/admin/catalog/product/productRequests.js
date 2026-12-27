import { sendForJson } from '../../shared/request';

const endpoint = (id, action, locale) => `/admin/api/hive/catalog/products/${encodeURIComponent(id)}/${action}?locale=${encodeURIComponent(locale)}`;

export const copyProduct = (id, locale, sku, withVariants) => sendForJson('POST', endpoint(id, 'copy', locale), { sku, withVariants });

export const copyLanguage = (id, locale, from, overwrite) => sendForJson('POST', endpoint(id, 'copy-language', locale), { from, overwrite });

export const discardDraft = (id, locale) => sendForJson('DELETE', endpoint(id, 'draft', locale));
