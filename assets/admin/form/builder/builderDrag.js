// Drag and drop of steps, and of fields within a step or onto another step. Free of React: it returns the attributes
// of a draggable element, wired to the builder store.
import { canMoveField } from './builderFields.js';

const NO_FIELD_DRAG = { fieldDrag: null, fieldDropIndex: null, fieldDropStep: null };

// A field dragged over a step tab may drop there; a step dragged over another takes its place.
function stepDragOver(store, index, event) {
  const { fieldDrag } = store;
  if (fieldDrag !== null) {
    if (fieldDrag.step !== index && canMoveField(store.builder.steps, fieldDrag, index)) {
      event.preventDefault();
      if (store.fieldDropStep !== index) {
        store.set({ fieldDropStep: index });
      }
    }

    return;
  }
  if (store.dragIndex === null) {
    return;
  }
  event.preventDefault();
  if (store.dropIndex !== index) {
    store.set({ dropIndex: index });
  }
}

/** The attributes of the step tab at `index`; none while the builder is read-only. */
export function stepDragProps(store, index) {
  if (store.readOnly) {
    return {};
  }

  return {
    draggable: true,
    onDragStart: (event) => {
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', String(index));
      store.set({ dragIndex: index });
    },
    onDragOver: (event) => stepDragOver(store, index, event),
    onDragLeave: () => {
      if (store.fieldDropStep === index) {
        store.set({ fieldDropStep: null });
      }
    },
    onDrop: (event) => {
      event.preventDefault();
      const { dragIndex: from, fieldDrag } = store;
      store.set({ dragIndex: null, dropIndex: null, ...NO_FIELD_DRAG });
      if (fieldDrag !== null) {
        store.fields.move(fieldDrag, { step: index });
      } else if (from !== null) {
        store.steps.move(from, index);
      }
    },
    onDragEnd: () => store.set({ dragIndex: null, dropIndex: null }),
  };
}

/** The attributes of the field card at `index` of the selected step; none while the builder is read-only. */
export function fieldDragProps(store, index) {
  if (store.readOnly) {
    return {};
  }

  return {
    draggable: true,
    onDragStart: (event) => {
      event.stopPropagation();
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', String(index));
      store.set({ fieldDrag: { step: store.builder.selectedStep, field: index } });
    },
    onDragOver: (event) => {
      if (store.fieldDrag?.step !== store.builder.selectedStep) {
        return;
      }
      event.preventDefault();
      if (store.fieldDropIndex !== index) {
        store.set({ fieldDropIndex: index });
      }
    },
    onDrop: (event) => {
      event.preventDefault();
      event.stopPropagation();
      const { fieldDrag } = store;
      store.set(NO_FIELD_DRAG);
      if (fieldDrag !== null) {
        store.fields.move(fieldDrag, { step: store.builder.selectedStep, field: index });
      }
    },
    onDragEnd: () => store.set(NO_FIELD_DRAG),
  };
}

/** Which drop the step tab at `index` shows: `field`, `step` or none. */
export function stepDropKind(store, index) {
  if (store.fieldDropStep === index) {
    return 'field';
  }

  return store.dropIndex === index && store.dragIndex !== index ? 'step' : undefined;
}

/** Whether the field card at `index` shows that a dragged field lands above it. */
export function isFieldDropTarget(store, index) {
  const { fieldDrag, fieldDropIndex } = store;

  return fieldDropIndex === index && fieldDrag?.step === store.builder.selectedStep && fieldDrag.field !== index;
}
