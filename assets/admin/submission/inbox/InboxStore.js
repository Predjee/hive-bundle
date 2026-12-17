import { action, extendObservable, observable } from 'mobx';
import { loadFilterQuestions, loadList } from './inboxRequests';
import { NO_FILTERS, filterParameters, isFiltering, withinQuestions } from './inboxFilterState';
import { ALL_CHIP, appendPage, debounce, listQuery } from './inboxState';

const PAGE_SIZE = 30;
const SEARCH_DEBOUNCE_MS = 300;

// The submissions of one form as the inbox lists them: the loaded pages, the view chip, the search and the filters.
// Only the answer to the latest request is used, so a pill that applies at once beats typed dates that wait.
export default class InboxStore {
  request = 0;

  constructor(formId) {
    this.formId = formId;
    extendObservable(this, {
      rows: [],
      total: 0,
      counts: [],
      page: 1,
      chip: ALL_CHIP,
      search: '',
      filters: NO_FILTERS,
      questions: [],
      published: true,
      followUp: false,
      pages: [],
      loading: false,
      failed: false,
    }, { filters: observable.ref, questions: observable.ref });

    this.set = action((values) => Object.assign(this, values));
    this.loadLater = debounce(() => this.load(1), SEARCH_DEBOUNCE_MS);
  }

  get filtering() {
    return isFiltering(this.filters);
  }

  get trimmedSearch() {
    return this.search.trim();
  }

  query(page, limit) {
    return listQuery({
      page, limit, chip: this.chip, search: this.trimmedSearch, filters: filterParameters(this.filters, { followUp: this.followUp }),
    });
  }

  load(page) {
    const request = ++this.request;
    this.set({ loading: true, failed: false });

    loadList(this.formId, this.query(page, PAGE_SIZE))
      .then((data) => {
        if (request !== this.request) {
          return;
        }
        const nextRows = data._embedded?.hive_submissions ?? [];
        this.set({
          rows: page === 1 ? nextRows : appendPage(this.rows, nextRows),
          total: data.total ?? 0,
          counts: data.counts ?? [],
          published: data.form?.published !== false,
          followUp: data.form?.followUp === true,
          pages: Array.isArray(data.form?.pages) ? data.form.pages.filter((title) => typeof title === 'string' && title !== '') : [],
          page,
          loading: false,
        });
      })
      .catch(() => request === this.request && this.set({ loading: false, failed: true }));
  }

  loadQuestions() {
    loadFilterQuestions(this.formId)
      .then((data) => this.set({ questions: Array.isArray(data.questions) ? data.questions : [] }))
      .catch(() => {});
  }

  chooseChip = (key) => {
    this.set({ chip: key });
    this.load(1);
  };

  changeSearch = (search) => {
    this.set({ search });
    this.loadLater();
  };

  // A ticked pill applies at once; typed dates wait like the search does.
  applyFilters = (filters) => {
    this.loadLater.cancel();
    this.set({ filters: withinQuestions(filters, this.questions) });
    this.load(1);
  };

  applyFiltersLater = (filters) => {
    this.set({ filters: withinQuestions(filters, this.questions) });
    this.loadLater();
  };

  showAll = () => {
    this.set({ search: '', filters: NO_FILTERS });
    this.chooseChip(ALL_CHIP);
  };

  // The row is replaced in place, so the selection and the loaded pages stay; only the counts are fetched again.
  replaceRow(row, replace) {
    this.set({ rows: replace(this.rows, row) });
    loadList(this.formId, this.query(1, 1))
      .then((data) => this.set({ counts: data.counts ?? this.counts, total: data.total ?? this.total }))
      .catch(() => {});
  }

  dispose() {
    this.loadLater.cancel();
  }
}
