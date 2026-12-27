import { WorkspaceListStore } from '../../shared/workspace';
import { loadForms } from './formListRequests';

// The forms as the workspace lists them, by title; `kind` keeps those of one form kind.
export default class FormStore extends WorkspaceListStore {
  constructor(kind) {
    super();
    this.kind = kind;
  }

  fetchPage(query) {
    return loadForms(query, this.kind);
  }

  rowsOf(data) {
    return data._embedded?.hive_forms ?? [];
  }
}
