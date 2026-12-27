import { userStore } from 'sulu-admin-bundle/stores';
import { dateText, dateTimeText } from './moments';

/**
 * The language the editor works in, for dates, times and amounts; not the content language a form or product is
 * filled in for, which a route may carry.
 */
export function interfaceLocale() {
  return userStore.systemLocale || document.documentElement.lang || undefined;
}

export const interfaceDate = (iso) => dateText(iso, interfaceLocale());

export const interfaceDateTime = (iso) => dateTimeText(iso, interfaceLocale());

export const interfaceNumber = (value) => new Intl.NumberFormat(interfaceLocale()).format(value);
