import { getJson, sendForJson } from '../../shared/request';
import { countQuery } from './bulkScope';

const ENDPOINT = '/admin/api/hive/catalog/bulk-edits';

export const countProducts = (scope, locale) => getJson(`${ENDPOINT}/count?${countQuery(scope, locale)}`);

export const startBulkEdit = (scope, locale, form) => sendForJson('POST', `${ENDPOINT}?locale=${encodeURIComponent(locale)}`, { ...scope, form });

export const loadJob = (id) => getJson(`${ENDPOINT}/${encodeURIComponent(id)}`);
