import { toJS } from 'mobx';

/**
 * As Sulu's form view does: back to the `backView` of the record's tabs, keeping the content language, and a language
 * choice when the tabs have more than one.
 */
export function backButtonOf(router, resourceStore) {
  const { backView } = router.route.options;
  if (!backView) {
    return undefined;
  }

  const locale = resourceStore?.locale?.get?.();

  return { onClick: () => router.restore(backView, locale ? { locale } : {}) };
}

export function localeChoiceOf(router, resourceStore, locales) {
  const options = toJS(locales) ?? [];
  if (!resourceStore?.locale || options.length < 2) {
    return undefined;
  }

  return {
    value: resourceStore.locale.get(),
    onChange: (locale) => router.navigate(router.route.name, { ...router.attributes, locale }),
    options: options.map((locale) => ({ value: locale, label: locale })),
  };
}
