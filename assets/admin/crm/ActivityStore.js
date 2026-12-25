import { WorkspaceListStore } from '../shared/workspace';
import { listJson } from '../shared/workspace/listResponse.js';
import { activityEndpoint } from './activityState';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

export default class ActivityStore extends WorkspaceListStore {
  constructor(contactId) {
    super();
    this.contactId = contactId;
  }

  fetchPage(query) {
    return fetch(`${activityEndpoint(this.contactId)}?${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  rowsOf(data) {
    return data._embedded?.hive_contact_activity ?? [];
  }
}
