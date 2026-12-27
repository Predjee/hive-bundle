import { extendObservable, observable } from 'mobx';
import { ALL_VIEW, WorkspaceListStore } from '../../shared/workspace';
import { loadFilterQuestions, loadList } from './inboxRequests';
import { NO_FILTERS, filterParameters, isFiltering, withinQuestions } from './inboxFilterState';

// The submissions of one form as the inbox lists them, with the filters on its questions. A pill that applies at once
// beats typed dates that wait, as only the latest answer is used.
export default class InboxStore extends WorkspaceListStore {
  constructor(formId) {
    super();
    this.formId = formId;
    extendObservable(this, {
      filters: NO_FILTERS,
      questions: [],
      published: true,
      followUp: false,
      pages: [],
    }, { filters: observable.ref, questions: observable.ref, pages: observable.ref });
  }

  get filtering() {
    return isFiltering(this.filters);
  }

  fetchPage(query) {
    return loadList(this.formId, query);
  }

  rowsOf(data) {
    return data._embedded?.hive_submissions ?? [];
  }

  filterParameters() {
    return filterParameters(this.filters, { followUp: this.followUp });
  }

  receive(data) {
    this.set({
      published: data.form?.published !== false,
      followUp: data.form?.followUp === true,
      pages: Array.isArray(data.form?.pages) ? data.form.pages.filter((title) => typeof title === 'string' && title !== '') : [],
    });
  }

  loadQuestions() {
    loadFilterQuestions(this.formId)
      .then((data) => this.set({ questions: Array.isArray(data.questions) ? data.questions : [] }))
      .catch(() => {});
  }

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
    this.chooseChip(ALL_VIEW);
  };
}
