import { WorkspaceListStore } from '../../shared/workspace';
import { listJson } from '../../shared/workspace/listResponse';
import { SETUP_KINDS } from './setupKinds';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

// One list of the catalogue's setup in one content language; the server searches the names.
export default class SetupStore extends WorkspaceListStore {
  constructor(kind, locale) {
    super();
    this.kind = SETUP_KINDS[kind];
    this.locale = locale;
  }

  fetchPage(query) {
    return fetch(`${this.kind.endpoint}?${query}&locale=${encodeURIComponent(this.locale)}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  rowsOf(data) {
    return data._embedded?.[this.kind.resourceKey] ?? [];
  }

  remove(id) {
    return fetch(`${this.kind.endpoint}/${encodeURIComponent(id)}`, { method: 'DELETE', credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }
}
