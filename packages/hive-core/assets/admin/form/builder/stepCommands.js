// What the editor does to the steps. Free of React and Sulu: it works on the builder store, which hands every change
// to Sulu's form and moves focus once the target is rendered.
import { focusId, itemKey, moveButtonAfter, positionAfterDelete } from './builderFocus.js';
import { fieldKeyAt, rowKeyAt } from './builderPlaces.js';
import { addStep, moveStep, removeStep, stepTitle, updateStep } from './builderState.js';
import { uuidV7 } from './uuid.js';

const TAB_KEYS = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];

export default class StepCommands {
  constructor(store) {
    this.store = store;
  }

  titleOf(step) {
    return stepTitle(step) || this.store.t('untitled_step');
  }

  add = () => {
    this.store.afterAction('step-settings', this.store.t('announce.step_added'));
    this.store.finish(addStep(this.store.builder, uuidV7()));
  };

  /** `direction` is the move button used ('up' or 'down'), or null for dragging. */
  move(from, to, direction = null) {
    const builder = this.store.builder;
    const next = moveStep(builder, from, to);
    if (next === builder) {
      return;
    }

    const count = next.steps.length;
    const key = itemKey(next.steps[to], to);
    this.store.afterAction(
      direction === null ? null : focusId(`step-${moveButtonAfter(direction, to, count)}`, key),
      this.store.t('announce.step_moved', { title: this.titleOf(next.steps[to]), position: to + 1, count }),
    );
    this.store.finish(next);
  }

  requestDelete(index) {
    this.store.set({ deleteIndex: index });
  }

  confirmDelete = () => {
    const { deleteIndex } = this.store;
    const builder = this.store.builder;
    const next = removeStep(builder, deleteIndex);
    const position = positionAfterDelete(deleteIndex, next.steps.length);
    this.store.afterAction(
      position === null ? 'add-step' : focusId('step', itemKey(next.steps[position], position)),
      this.store.t('announce.step_deleted', { title: this.titleOf(builder.steps[deleteIndex]) }),
    );
    this.store.set({ deleteIndex: null });
    this.store.finish(next);
  };

  cancelDelete = () => {
    const { deleteIndex } = this.store;
    this.store.afterAction(focusId('step-delete', itemKey(this.store.builder.steps[deleteIndex], deleteIndex)));
    this.store.set({ deleteIndex: null });
  };

  change(key, value) {
    const builder = this.store.builder;
    this.store.commit(updateStep(builder, builder.selectedStep, key, value ?? ''));
  }

  changeConditions = (key, value) => {
    const builder = this.store.builder;
    this.store.commit(updateStep(builder, builder.selectedStep, key, value));
  };

  select(index) {
    this.store.set({ selectedStep: index, selectedField: null, selectedRow: null, rowPalette: null });
  }

  // WAI-ARIA tabs: one tab stop; arrow keys, Home and End move between steps and select them.
  tabKeyDown = (event) => {
    const { steps, selectedStep: current } = this.store.builder;
    const count = steps.length;
    if (!TAB_KEYS.includes(event.key) || count === 0) {
      return;
    }
    event.preventDefault();
    const next = { ArrowLeft: current - 1, ArrowRight: current + 1, Home: 0, End: count - 1 }[event.key];
    const index = (next + count) % count;
    this.store.afterAction(focusId('step', itemKey(steps[index], index)));
    this.select(index);
  };

  showProblem(problem) {
    if (problem.step === null) {
      return;
    }
    const { steps } = this.store.builder;
    let target = focusId('step', itemKey(steps[problem.step], problem.step));
    if (problem.row !== null) {
      target = focusId('row', rowKeyAt(steps, problem.step, problem.field, problem.row));
    } else if (problem.field !== null) {
      target = focusId('field', fieldKeyAt(steps, problem.step, problem.field));
    }
    this.store.afterAction(target);
    this.store.set({ selectedStep: problem.step, selectedField: problem.field, selectedRow: problem.row, rowPalette: null });
  }
}
