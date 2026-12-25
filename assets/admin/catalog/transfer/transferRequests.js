import { sendForJson } from '../../shared/request';

const ENDPOINT = '/admin/api/hive/catalog/imports';

export function uploadImport(file, locale) {
  const body = new FormData();
  body.append('file', file);

  return sendForJson('POST', `${ENDPOINT}?locale=${encodeURIComponent(locale)}`, body);
}

export const startImport = (preview, mapping, trial, locale) =>
  sendForJson('POST', `${ENDPOINT}/${encodeURIComponent(preview.upload)}?locale=${encodeURIComponent(locale)}`, { format: preview.format, mapping, trial });
