import { resourceRouteRegistry } from 'sulu-admin-bundle/services';
import { WorkspaceListStore } from '../workspace';
import { listJson } from '../workspace/listResponse';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

/** The records of a resource, in one content language when it has them. */
export default class RecordListStore extends WorkspaceListStore {
  constructor(resourceKey, locale) {
    super();
    this.resourceKey = resourceKey;
    this.locale = locale;
  }

  fetchPage(query) {
    const url = resourceRouteRegistry.getUrl('list', this.resourceKey, this.locale ? { locale: this.locale } : {});

    return fetch(`${url}${url.includes('?') ? '&' : '?'}${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  rowsOf(data) {
    return data._embedded?.[this.resourceKey] ?? [];
  }
}
