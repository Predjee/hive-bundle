import { translate } from 'sulu-admin-bundle/utils';

export const t = (key, parameters) => translate(`yiggle_hive.commerce.invoice_layout.editor.${key}`, parameters);

/** Block, zone and setting labels are keys the server sends; a host block brings its own. */
export function serverLabel(key) {
  return key ? translate(key) : '';
}
