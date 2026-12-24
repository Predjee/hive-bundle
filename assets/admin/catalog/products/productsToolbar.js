import { translate } from 'sulu-admin-bundle/utils';

const t = (key) => translate(`yiggle_hive.catalog.${key}`);

/** The content language choice of a catalogue workspace, when the site has more than one. */
export function localeChoice(locales, value, onChange) {
  const options = Array.isArray(locales) ? locales : [];

  return options.length > 1 ? { value, onChange, options: options.map((locale) => ({ value: locale, label: locale })) } : undefined;
}

/**
 * The product workspace's toolbar, called on the view: the content language, then add, change many, import and
 * export; each only where the editor may. Help follows from `withHelp`.
 */
export default function productsToolbar() {
  const { options } = this;
  const items = [];
  if (options.addView) {
    items.push({ type: 'button', label: translate('sulu_admin.add'), icon: 'su-plus-circle', onClick: this.add });
  }
  if (options.bulkEditView) {
    items.push({ type: 'button', label: t('bulk.button'), icon: 'su-pen', onClick: this.changeMany });
  }
  if (options.importView) {
    items.push({ type: 'button', label: t('transfer.import'), icon: 'su-upload', onClick: this.importMany });
  }
  items.push({ type: 'button', label: t('transfer.export'), icon: 'su-download', onClick: this.exportShown });

  return {
    locale: localeChoice(options.locales, this.locale, this.changeLocale),
    items,
  };
}
