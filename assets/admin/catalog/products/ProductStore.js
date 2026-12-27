import { extendObservable, observable } from 'mobx';
import { ALL_VIEW, WorkspaceListStore } from '../../shared/workspace';
import { loadProductFilters, loadProducts } from './productListRequests';
import { NO_FILTERS, filterParameters, isFiltering, withinGroups } from './productListState';

// The products of one content language as the workspace lists them, with what they can be filtered on.
export default class ProductStore extends WorkspaceListStore {
  constructor(locale) {
    super();
    this.locale = locale;
    extendObservable(this, { filters: NO_FILTERS, groups: [] }, { filters: observable.ref, groups: observable.ref });
  }

  get filtering() {
    return isFiltering(this.filters);
  }

  fetchPage(query) {
    return loadProducts(`${query}&locale=${encodeURIComponent(this.locale)}`);
  }

  rowsOf(data) {
    return data._embedded?.hive_catalog_products ?? [];
  }

  filterParameters() {
    return filterParameters(this.filters);
  }

  loadGroups() {
    loadProductFilters(this.locale)
      .then((groups) => this.set({ groups: Array.isArray(groups) ? groups : [] }))
      .catch(() => {});
  }

  applyFilters = (filters) => {
    this.set({ filters: withinGroups(filters, this.groups) });
    this.load(1);
  };

  showAll = () => {
    this.set({ search: '', filters: NO_FILTERS });
    this.chooseChip(ALL_VIEW);
  };
}
