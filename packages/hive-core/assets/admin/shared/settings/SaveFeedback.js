import { action, extendObservable } from 'mobx';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import { translate } from 'sulu-admin-bundle/utils';
import { serverErrorTarget, shownErrors } from './documentModel';

const t = (key, parameters) => translate(`yiggle_hive.settings.${key}`, parameters);
const SAVED_TICK_MS = 1800;

// What the editor sees of saving: a field's error once it is finished or a save failed, the server's error on the
// field it names, a short saved tick, and the messages.
export default class SaveFeedback {
  constructor() {
    extendObservable(this, {
      serverError: null,
      errors: [],
      showAll: false,
      finished: [],
      justSaved: false,
    });
  }

  visibleErrors(formErrors) {
    return shownErrors(formErrors, { showAll: this.showAll, finished: this.finished });
  }

  reset = action(() => {
    this.showAll = false;
    this.finished.splice(0, this.finished.length);
  });

  finishField = action((name) => {
    if (!this.finished.includes(name)) {
      this.finished.push(name);
    }
  });

  setServerError = action((error) => {
    this.serverError = error;
    if (error === null) {
      this.errors.splice(0, this.errors.length);
    }
  });

  saved = action(() => {
    snackbarStore.add({ type: 'success', text: t('saved') }, 4000);
    clearTimeout(this.savedTimer);
    this.justSaved = true;
    this.savedTimer = setTimeout(action(() => {
      this.justSaved = false;
    }), SAVED_TICK_MS);
  });

  undone() {
    this.setServerError(null);
    snackbarStore.add({ type: 'info', text: t('undone') }, 4000);
  }

  /** The field the editor should go to, if the failure names one. */
  failed = action((error, sections, formErrors) => {
    this.showAll = true;
    const target = error && typeof error === 'object' ? serverErrorTarget(sections, error) : null;
    if (target) {
      this.setServerError({ field: target.field, message: error.detail || t('save_failed_one') });

      return target.field;
    }
    const failing = Object.keys(formErrors ?? {}).filter((name) => formErrors[name]);
    if (failing.length > 0) {
      snackbarStore.add({ type: 'error', text: t('save_failed', { count: failing.length }) }, 6000);

      return failing[0];
    }
    snackbarStore.add({ type: 'error', text: (error && error.detail) || translate('sulu_admin.form_save_server_error') }, 6000);

    return null;
  });

  dispose() {
    clearTimeout(this.savedTimer);
  }
}
