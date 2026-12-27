import { extendObservable, observable } from 'mobx';
import { ALL_VIEW, WorkspaceListStore } from '../../shared/workspace';
import { loadInvoices } from './invoiceRequests';
import { NO_FILTERS, filterParameters, isFiltering, withinForms } from './invoiceListState';

// The invoices and credit notes as the workspace lists them, with the forms they can be filtered on.
export default class InvoiceStore extends WorkspaceListStore {
  constructor() {
    super();
    extendObservable(this, { filters: NO_FILTERS, forms: [] }, { filters: observable.ref, forms: observable.ref });
  }

  get filtering() {
    return isFiltering(this.filters);
  }

  fetchPage(query) {
    return loadInvoices(query);
  }

  rowsOf(data) {
    return data._embedded?.hive_invoices ?? [];
  }

  filterParameters() {
    return filterParameters(this.filters);
  }

  receive(data) {
    this.set({ forms: Array.isArray(data.forms) ? data.forms : [] });
  }

  // A ticked form applies at once; typed dates wait like the search does.
  applyFilters = (filters) => {
    this.loadLater.cancel();
    this.set({ filters: withinForms(filters, this.forms) });
    this.load(1);
  };

  applyFiltersLater = (filters) => {
    this.set({ filters });
    this.loadLater();
  };

  showAll = () => {
    this.set({ search: '', filters: NO_FILTERS });
    this.chooseChip(ALL_VIEW);
  };
}
