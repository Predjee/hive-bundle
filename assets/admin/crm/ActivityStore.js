import { extendObservable, observable } from 'mobx';
import { WorkspaceListStore } from '../shared/workspace';
import { listJson } from '../shared/workspace/listResponse.js';
import { activityEndpoint } from './activityState';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

export default class ActivityStore extends WorkspaceListStore {
  constructor(contactId) {
    super();
    this.contactId = contactId;
    extendObservable(this, { mergedInto: null, merged: [], mailConsent: null }, { mailConsent: observable.ref, mergedInto: observable.ref, merged: observable.ref });
  }

  fetchPage(query) {
    return fetch(`${activityEndpoint(this.contactId)}?${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  receive(data) {
    this.set({ mergedInto: data.mergedInto ?? null, merged: data.merged ?? [], mailConsent: data.mailConsent ?? null });
  }

  rowsOf(data) {
    return data._embedded?.hive_contact_activity ?? [];
  }
}
