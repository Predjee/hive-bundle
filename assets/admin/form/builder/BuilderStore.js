import { action, computed, extendObservable, observable, toJS } from 'mobx';
import { MAIL_SETTING_KEYS } from './fieldDependents';
import { focusMarked } from './builderFocus';
import {
  fieldTypeCatalog, isPricedType, load, save, selectField, selectRow, selectStep,
} from './builderState';
import { conditionFieldTypes, conditionStatuses } from './conditionStatus';
import { definitionProblems, serverProblem } from './definitionProblems';
import FieldCommands from './fieldCommands';
import { savedNames } from './fieldNames';
import { memoizeLast } from './memoizeLast';
import RowCommands from './rowCommands';
import StepCommands from './stepCommands';

// FormInspector has no way to remove a save handler, so each form registers one that calls its current builder.
const savedListeners = new WeakMap();

const REFERENCES = [
  'fieldDrag', 'moveWarning', 'deleteRow', 'usage', 'saved', 'unlockedNames', 'nameDialog', 'serverProblem', 'announcement',
];

/**
 * What the editor has selected and open, and the one way a change reaches Sulu: every change goes through `onChange`
 * with the whole `steps` value, so Sulu's form view keeps handling dirty state, validation and saving.
 */
export default class BuilderStore {
  pendingFocus = null;

  mounted = false;

  // Large forms stay fast: the plain copy of the value and everything derived from it are computed once per change, not
  // on every render or selection.
  plainValue = memoizeLast((value) => computed(() => toJS(value), { keepAlive: true }));

  analysis = memoizeLast((steps, types) => {
    const fieldTypes = conditionFieldTypes(types);
    const yesNo = { yes: this.translate('yiggle_hive.form.condition.yes'), no: this.translate('yiggle_hive.form.condition.no') };

    return {
      catalog: fieldTypeCatalog(types),
      statuses: conditionStatuses(steps, fieldTypes, yesNo),
      problems: definitionProblems(steps, types, fieldTypes),
    };
  });

  constructor(getProps, translate) {
    this.getProps = getProps;
    this.translate = translate;
    extendObservable(this, {
      selectedStep: 0, selectedField: null, selectedRow: null, deleteIndex: null, dragIndex: null, dropIndex: null,
      paletteOpen: false, fieldDrag: null, fieldDropIndex: null, fieldDropStep: null, deleteField: null, moveWarning: null,
      rowPalette: null, deleteRow: null, usage: null, saved: new Map(), unlockedNames: [], nameDialog: null,
      serverProblem: null, problemsOpen: false, announcement: null, focusRequest: 0,
    }, Object.fromEntries(REFERENCES.map((name) => [name, observable.ref])));
    this.steps = new StepCommands(this);
    this.fields = new FieldCommands(this);
    this.rows = new RowCommands(this);
  }

  t = (key, parameters) => this.translate(`yiggle_hive.form.builder.${key}`, parameters);

  set = action((changes) => {
    Object.assign(this, changes);
  });

  get props() {
    return this.getProps();
  }

  get types() {
    return this.props.types;
  }

  // Sulu disables the field for users who may view but not edit the form; they browse, nothing changes.
  get readOnly() {
    return Boolean(this.props.disabled);
  }

  get currency() {
    return this.props.schemaOptions?.currency?.value;
  }

  get locale() {
    return this.props.router?.attributes?.locale || document.documentElement.lang || undefined;
  }

  get builder() {
    const builder = selectField(selectStep(load(this.plainValue(this.props.value).get()), this.selectedStep), this.selectedField);

    return selectRow(builder, this.selectedRow);
  }

  // The Email tab's settings live in the same form, so the builder can tell which mails use a field.
  get mailSettings() {
    const { formInspector } = this.props;

    return formInspector
      ? Object.fromEntries(MAIL_SETTING_KEYS.map((key) => [key, toJS(formInspector.getValueByPath(`/${key}`))]))
      : null;
  }

  commit(next) {
    const sameField = next.selectedStep === this.selectedStep && next.selectedField === this.selectedField;
    this.set({ selectedStep: next.selectedStep, selectedField: next.selectedField, selectedRow: sameField ? (next.selectedRow ?? null) : null });
    this.props.onChange(save(next));
  }

  finish(next) {
    this.commit(next);
    this.props.onFinish?.();
  }

  finishRow(next) {
    this.set({ selectedField: next.selectedField, selectedRow: next.selectedRow });
    this.props.onChange(save(next));
    this.props.onFinish?.();
  }

  finishField = (dataPath, schemaPath) => this.props.onFinish?.(dataPath, schemaPath);

  finishEditing = () => this.props.onFinish?.();

  groupState(field) {
    const builder = this.builder;

    return field === builder.selectedField ? builder : { ...builder, selectedField: field, selectedRow: null };
  }

  // Focus moves once its target is rendered (focusIn after the next render); the live region reads the announcement.
  afterAction(focus, announcement = null) {
    this.pendingFocus = focus;
    this.set({ focusRequest: this.focusRequest + 1 });
    if (announcement !== null) {
      this.set({ announcement: { id: (this.announcement?.id ?? 0) + 1, text: announcement } });
    }
  }

  focusIn(root) {
    if (this.pendingFocus !== null && focusMarked(root, this.pendingFocus)) {
      this.pendingFocus = null;
    }
  }

  analysisOf(steps) {
    return this.analysis(steps, this.types);
  }

  problemsOf(steps) {
    const { problems } = this.analysisOf(steps);

    return this.serverProblem ? [this.serverProblem, ...problems] : problems;
  }

  stepTitleHasError(index) {
    return Boolean(toJS(this.props.error)?.[index]?.title);
  }

  stepHasError(index, problems) {
    return this.stepTitleHasError(index) || problems.some((problem) => problem.step === index);
  }

  // Orders keep the lines they were placed with, so a price change only reaches new orders. No order has a new field.
  priceNotice(type, wasThere) {
    const orders = this.usage?.orders ?? 0;

    return wasThere && orders > 0 && isPricedType(this.types, type) ? this.t('price_change_notice', { count: orders }) : null;
  }

  connect(formInspector) {
    if (formInspector && !savedListeners.has(formInspector)) {
      formInspector.addSaveHandler(() => savedListeners.get(formInspector)?.handleSaved());
    }
    if (formInspector) {
      savedListeners.set(formInspector, this);
    }
    this.mounted = true;
    this.set({ saved: formInspector?.id ? savedNames(toJS(this.props.value)) : new Map() });
    this.loadUsage();
  }

  disconnect(formInspector) {
    this.mounted = false;
    if (savedListeners.get(formInspector) === this) {
      savedListeners.delete(formInspector);
    }
  }

  handleSaved() {
    this.set({ saved: savedNames(toJS(this.props.value)), unlockedNames: [], nameDialog: null });
    this.loadUsage();
  }

  handleSaveResult = (error) => {
    if (!this.mounted) {
      return;
    }
    const problem = error ? serverProblem(error, toJS(this.props.value)) : null;
    this.set({ serverProblem: problem, problemsOpen: this.problemsOpen || problem !== null });
  };

  // Until the usage is known, stored names stay read-only.
  loadUsage() {
    const id = this.props.formInspector?.id;
    if (!id) {
      return;
    }

    fetch(`/admin/api/hive/forms/${encodeURIComponent(id)}/field-usage`, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then((response) => (response.ok ? response.json() : null))
      .then((usage) => {
        if (this.mounted && usage) {
          this.set({ usage });
        }
      })
      .catch(() => {});
  }
}
