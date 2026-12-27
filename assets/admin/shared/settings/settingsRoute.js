import { toJS } from 'mobx';
import { Requester } from 'sulu-admin-bundle/services';
import { formToolbarActionRegistry } from 'sulu-admin-bundle/views';

// What a settings document takes from its Sulu route: the options of its form store, the schema and the toolbar
// actions. `sulu_admin.save` among them turns on saving.

const SAVE_ACTION = 'sulu_admin.save';

export function routerAttributeOptions(mapping, attributes) {
  const options = {};
  Object.entries(toJS(mapping) ?? {}).forEach(([key, name]) => {
    const attribute = Number.isNaN(Number(key)) ? key : name;
    if (attributes?.[attribute] !== undefined) {
      options[name] = attributes[attribute];
    }
  });

  return options;
}

export function canSave(route) {
  return (toJS(route.options.toolbarActions) ?? []).some((toolbarAction) => toolbarAction?.type === SAVE_ACTION);
}

// Sulu's form toolbar actions take the form view as their form; the settings document offers what they use of it.
export function toolbarActionsOf(router, formStore, form, resourceStore) {
  return (toJS(router.route.options.toolbarActions) ?? [])
    .filter((toolbarAction) => toolbarAction?.type && toolbarAction.type !== SAVE_ACTION)
    .map((toolbarAction) => new (formToolbarActionRegistry.get(toolbarAction.type))(
      formStore,
      form,
      router,
      undefined,
      toolbarAction.options ?? {},
      resourceStore,
    ));
}

// The same options as Sulu's metadata request, so choices that depend on the form (its email fields) match.
export function fetchSchema(formKey, metadataOptions, locale) {
  const query = new URLSearchParams({ ...metadataOptions, ...(locale ? { locale } : {}) }).toString();

  return Requester.get(`/admin/api/hive/settings-schema/${encodeURIComponent(formKey)}${query ? `?${query}` : ''}`);
}
