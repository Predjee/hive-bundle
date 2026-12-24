import { WorkspaceListStore } from '../../shared/workspace';
import { listJson } from '../../shared/workspace/listResponse';

const ENDPOINT = '/admin/api/hive/catalog/categories';
const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

// Every category of one content language as one outline; the server searches the paths.
export default class CategoryStore extends WorkspaceListStore {
  constructor(locale) {
    super();
    this.locale = locale;
  }

  fetchPage(query) {
    return fetch(`${ENDPOINT}?${query}&outline=1&locale=${encodeURIComponent(this.locale)}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  rowsOf(data) {
    return data._embedded?.hive_catalog_categories ?? [];
  }

  move(id, destination) {
    const query = new URLSearchParams({ action: 'move', destination, locale: this.locale });

    return fetch(`${ENDPOINT}/${encodeURIComponent(id)}?${query}`, { method: 'POST', credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  remove(id) {
    return fetch(`${ENDPOINT}/${encodeURIComponent(id)}`, { method: 'DELETE', credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }
}
