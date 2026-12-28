import { extendObservable, observable } from 'mobx';
import { WorkspaceListStore } from '../../shared/workspace';
import { listJson } from '../../shared/workspace/listResponse.js';
import { TO_DO, viewFor } from './orderListState';

const ENDPOINT = '/admin/api/hive/shop/orders';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

/** Opens on what there is to do; the server counts every view. */
export default class OrderStore extends WorkspaceListStore {
  constructor() {
    super();
    extendObservable(this, { start: [], productsUrl: '', checkout: null, makesLabels: false }, { start: observable.ref });
    this.set({ chip: TO_DO });
    this.chosen = null;
    const { chooseChip, changeSearch } = this;
    this.chooseChip = (key) => {
      this.chosen = key;
      chooseChip(key);
    };
    this.changeSearch = (search) => {
      this.set({ chip: viewFor(search, this.chosen) });
      changeSearch(search);
    };
  }

  fetchPage(query) {
    return fetch(`${ENDPOINT}?${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson).then((data) => {
      this.set({ start: data.start ?? [], productsUrl: data.productsUrl ?? '', checkout: data.checkout ?? null, makesLabels: data.makesLabels === true });

      return data;
    });
  }

  rowsOf(data) {
    return data._embedded?.hive_shop_orders ?? [];
  }

  showAll = () => {
    this.set({ search: '' });
    this.chooseChip('all');
  };
}
