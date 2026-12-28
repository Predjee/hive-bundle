import { action, extendObservable, observable } from 'mobx';
import { failureOf } from './listResponse';
import { ALL_VIEW, appendPage, debounce, listQuery, replaceRow } from './workspaceState';

const PAGE_SIZE = 30;
const SEARCH_DEBOUNCE_MS = 300;

/**
 * The loaded pages of a workspace list, its view chip and its search. A subclass fetches a page (`fetchPage(query)`),
 * finds its rows in the answer (`rowsOf(data)`), and may add filters (`filterParameters()`, `filtering`) and read the
 * rest of the answer (`receive(data)`). Only the answer to the latest request is used.
 */
export default class WorkspaceListStore {
  request = 0;

  constructor() {
    extendObservable(this, {
      rows: [],
      total: 0,
      counts: [],
      page: 1,
      chip: ALL_VIEW,
      search: '',
      loading: false,
      failure: null,
    }, { rows: observable.ref, counts: observable.ref });

    this.set = action((values) => Object.assign(this, values));
    this.loadLater = debounce(() => this.load(1), SEARCH_DEBOUNCE_MS);
  }

  get filtering() {
    return false;
  }

  /** `'session'` or `'load'` while the list could not be loaded, else null. */
  get failed() {
    return this.failure !== null;
  }

  get trimmedSearch() {
    return this.search.trim();
  }

  filterParameters() {
    return [];
  }

  receive() {}

  query(page, limit) {
    return listQuery({ page, limit, chip: this.chip, search: this.trimmedSearch, filters: this.filterParameters() });
  }

  load(page) {
    const request = ++this.request;
    this.set({ loading: true, failure: null });

    this.fetchPage(this.query(page, PAGE_SIZE))
      .then((data) => {
        if (request !== this.request) {
          return;
        }
        const nextRows = this.rowsOf(data);
        this.receive(data);
        this.set({
          rows: page === 1 ? nextRows : appendPage(this.rows, nextRows),
          total: data.total ?? 0,
          counts: Array.isArray(data.counts) ? data.counts : [],
          page,
          loading: false,
        });
      })
      .catch((error) => request === this.request && this.set({ loading: false, failure: failureOf(error) }));
  }

  chooseChip = (key) => {
    this.set({ chip: key });
    this.load(1);
  };

  changeSearch = (search) => {
    this.set({ search });
    this.loadLater();
  };

  showAll = () => {
    this.set({ search: '' });
    this.chooseChip(ALL_VIEW);
  };

  // The row is replaced in place, so the selection and the loaded pages stay; only the counts are fetched again, unless
  // another list is asked for meanwhile.
  replaceRow(row) {
    this.set({ rows: replaceRow(this.rows, row) });
    const { request } = this;
    this.fetchPage(this.query(1, 1))
      .then((data) => request === this.request && this.set({ counts: Array.isArray(data.counts) ? data.counts : this.counts, total: data.total ?? this.total }))
      .catch(() => {});
  }

  dispose() {
    this.request += 1;
    this.loadLater.cancel();
  }
}
