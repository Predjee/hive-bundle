import { WorkspaceListStore } from '../../shared/workspace';
import { listJson } from '../../shared/workspace/listResponse.js';
import { TO_DO } from './orderListState';

const ENDPOINT = '/admin/api/hive/shop/orders';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

/** Opens on what there is to do; the server counts every view. */
export default class OrderStore extends WorkspaceListStore {
  constructor() {
    super();
    this.set({ chip: TO_DO });
  }

  fetchPage(query) {
    return fetch(`${ENDPOINT}?${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);
  }

  rowsOf(data) {
    return data._embedded?.hive_shop_orders ?? [];
  }

  showAll = () => {
    this.set({ search: '' });
    this.chooseChip('all');
  };
}
