import { listJson } from '../../shared/workspace/listResponse.js';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
const FIELDS = 'id,title,places,status';

/** A page of forms, of one kind or of all; the server leaves out the forms the editor may not see. */
export function formListQuery(query, kind) {
  const params = new URLSearchParams(query);
  params.set('flat', 'true');
  params.set('fields', FIELDS);
  params.set('sortBy', 'title');
  if (params.has('search')) {
    params.set('searchFields', 'title');
  }
  if (kind) {
    params.set('kind', kind);
  }

  return params.toString();
}

export const loadForms = (query, kind) =>
  fetch(`/admin/api/hive/forms?${formListQuery(query, kind)}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
