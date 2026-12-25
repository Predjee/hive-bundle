import { userStore } from 'sulu-admin-bundle/stores';

/**
 * The language the editor works in, for dates, times and amounts; not the content language a form or product is
 * filled in for, which a route may carry.
 */
export function interfaceLocale() {
  return userStore.systemLocale || document.documentElement.lang || undefined;
}
