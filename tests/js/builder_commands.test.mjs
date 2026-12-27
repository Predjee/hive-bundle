import assert from 'node:assert/strict';
import { test } from 'node:test';
import { fieldDragProps, isFieldDropTarget, stepDragProps, stepDropKind } from '../../packages/hive-core/assets/admin/form/builder/builderDrag.js';
import { load, save, selectField, selectRow, selectStep } from '../../packages/hive-core/assets/admin/form/builder/builderState.js';
import FieldCommands from '../../packages/hive-core/assets/admin/form/builder/fieldCommands.js';
import RowCommands from '../../packages/hive-core/assets/admin/form/builder/rowCommands.js';
import StepCommands from '../../packages/hive-core/assets/admin/form/builder/stepCommands.js';

const LISTS = { 'shop_cart:products': [], 'customer:groups': [] };
const types = {
  step: { form: { conditions: { options: { field_types: { value: JSON.stringify({ known_answer: { operators: ['is'], values: 'options', lists: LISTS } }) } } }, fields: { types: {
    known_answer: { title: 'What we already know', form: { label: {}, optionSource: { options: { values: { value: [{ name: 'shop_cart:products', title: 'The cart' }, { name: 'customer:groups', title: 'The groups' }] } } } } },
    text: { title: 'Text', form: { label: {} } },
    repeatable_group: { title: 'Group', form: { label: {}, rowFields: { type: 'block', types: {
      text: { title: 'Text', form: { label: {} } },
    } } } },
  } } } },
};

const steps = () => [
  { id: 'step-a', type: 'step', title: 'Details', fields: [
    { id: 'f-name', type: 'text', name: 'name', label: 'Name' },
    { id: 'f-mail', type: 'text', name: 'mail', label: 'Mail' },
    { id: 'f-people', type: 'repeatable_group', name: 'people', label: 'People', rowFields: [
      { type: 'text', name: 'child', label: 'Child' },
      { type: 'text', name: 'school', label: 'School' },
    ] },
  ] },
  { id: 'step-b', type: 'step', title: 'Extras', fields: [] },
];

// The parts of BuilderStore the commands use, without MobX: a change is saved into `value` as Sulu's form would.
function store(value = steps(), extra = {}) {
  const fake = {
    value, types, readOnly: false, saved: new Map(), unlockedNames: [], mailSettings: null, finished: 0,
    selectedStep: 0, selectedField: null, selectedRow: null, deleteIndex: null, deleteField: null, deleteRow: null,
    paletteOpen: false, rowPalette: null, moveWarning: null, nameDialog: null,
    dragIndex: null, dropIndex: null, fieldDrag: null, fieldDropIndex: null, fieldDropStep: null,
    focus: null, announcements: [],
    t: (key, parameters) => (parameters ? `${key} ${JSON.stringify(parameters)}` : key),
    set(changes) {
      Object.assign(this, changes);
    },
    get builder() {
      return selectRow(selectField(selectStep(load(this.value), this.selectedStep), this.selectedField), this.selectedRow);
    },
    commit(next) {
      const sameField = next.selectedStep === this.selectedStep && next.selectedField === this.selectedField;
      this.set({ selectedStep: next.selectedStep, selectedField: next.selectedField, selectedRow: sameField ? (next.selectedRow ?? null) : null });
      this.value = save(next);
    },
    finish(next) {
      this.commit(next);
      this.finished += 1;
    },
    finishRow(next) {
      this.set({ selectedField: next.selectedField, selectedRow: next.selectedRow });
      this.value = save(next);
      this.finished += 1;
    },
    groupState(field) {
      const builder = this.builder;

      return field === builder.selectedField ? builder : { ...builder, selectedField: field, selectedRow: null };
    },
    afterAction(focus, announcement = null) {
      this.focus = focus;
      if (announcement !== null) {
        this.announcements.push(announcement);
      }
    },
    ...extra,
  };
  fake.steps = new StepCommands(fake);
  fake.fields = new FieldCommands(fake);
  fake.rows = new RowCommands(fake);

  return fake;
}

const names = (value, step = 0) => value[step].fields.map((field) => field.name);
const dragEvent = () => ({ prevented: false, stopped: false, dataTransfer: { setData() {} }, preventDefault() { this.prevented = true; }, stopPropagation() { this.stopped = true; } });

test('moving a step with its button keeps focus on that button and says where it went', () => {
  const builder = store();

  builder.steps.move(0, 1, 'down');

  assert.deepEqual(builder.value.map((step) => step.id), ['step-b', 'step-a']);
  assert.equal(builder.focus, 'step-up:step-a');
  assert.deepEqual(builder.announcements, ['announce.step_moved {"title":"Details","position":2,"count":2}']);
  assert.equal(builder.finished, 1);
});

test('deleting a step asks first, then focuses the step that takes its place', () => {
  const builder = store();

  builder.steps.requestDelete(0);
  assert.equal(builder.deleteIndex, 0);
  builder.steps.confirmDelete();

  assert.deepEqual(builder.value.map((step) => step.id), ['step-b']);
  assert.equal(builder.deleteIndex, null);
  assert.equal(builder.focus, 'step:step-b');
});

test('cancelling a delete gives focus back to the delete button', () => {
  const builder = store();

  builder.fields.requestDelete(1);
  builder.fields.cancelDelete();

  assert.equal(builder.deleteField, null);
  assert.equal(builder.focus, 'field-delete:f-mail');
  assert.deepEqual(names(builder.value), ['name', 'mail', 'people']);
});

test('the arrow keys move through the step tabs and wrap around', () => {
  const builder = store();
  const press = (key) => {
    const event = { key, prevented: false, preventDefault() { this.prevented = true; } };
    builder.steps.tabKeyDown(event);

    return event.prevented;
  };

  assert.equal(press('ArrowLeft'), true);
  assert.equal(builder.selectedStep, 1);
  assert.equal(press('ArrowRight'), true);
  assert.equal(builder.selectedStep, 0);
  assert.equal(press('End'), true);
  assert.equal(builder.selectedStep, 1);
  assert.equal(press('Tab'), false);
  assert.equal(builder.selectedStep, 1);
});

test('a field moved within its step keeps focus on the move button and says its new place', () => {
  const builder = store();

  builder.fields.move({ step: 0, field: 0 }, { step: 0, field: 1 }, 'down');

  assert.deepEqual(names(builder.value), ['mail', 'name', 'people']);
  assert.equal(builder.focus, 'field-down:f-name');
  assert.deepEqual(builder.announcements, ['announce.field_moved {"label":"Name","position":2,"count":3}']);
});

test('a field moved to another step is announced with that step', () => {
  const builder = store();

  builder.fields.moveToStep(0, 1);

  assert.deepEqual(names(builder.value), ['mail', 'people']);
  assert.deepEqual(names(builder.value, 1), ['name']);
  assert.equal(builder.focus, 'field:f-name');
  assert.deepEqual(builder.announcements, ['announce.field_moved_to_step {"label":"Name","step":"Extras"}']);
});

test('selecting a selected field again closes it', () => {
  const builder = store();

  builder.fields.select(1, false);
  assert.equal(builder.selectedField, 1);
  builder.fields.select(1, true);
  assert.equal(builder.selectedField, null);
});

test('a field type from the palette is added, selected and closes the palette', () => {
  const builder = store(steps(), { paletteOpen: true });

  builder.fields.selectType('text');

  assert.equal(builder.paletteOpen, false);
  assert.equal(builder.value[0].fields.length, 4);
  assert.equal(builder.selectedField, 3);
  assert.deepEqual(builder.announcements, ['announce.field_added {"label":"Text"}']);
});

test('a name stays locked until the editor confirms the dialog', () => {
  const builder = store();

  builder.fields.requestNameChange('f-name', null);
  assert.deepEqual(builder.nameDialog, { key: 'f-name', row: null });
  builder.fields.confirmNameChange();

  assert.equal(builder.nameDialog, null);
  assert.deepEqual(builder.unlockedNames, ['f-name']);
});

test('a row field moves inside its group and keeps focus on its button', () => {
  const builder = store();

  builder.rows.move(2, 0, 1, 'down');

  assert.deepEqual(builder.value[0].fields[2].rowFields.map((field) => field.name), ['school', 'child']);
  assert.equal(builder.selectedField, 2);
  assert.equal(builder.focus, 'row-up:f-people/index-1');
});

test('deleting the last row field focuses the add button of its group', () => {
  const value = steps();
  value[0].fields[2].rowFields = [{ type: 'text', name: 'child', label: 'Child' }];
  const builder = store(value);

  builder.rows.requestDelete(2, 0);
  builder.rows.confirmDelete();

  assert.deepEqual(builder.value[0].fields[2].rowFields, []);
  assert.equal(builder.deleteRow, null);
  assert.equal(builder.focus, 'add-row:f-people');
  assert.deepEqual(builder.announcements, ['announce.field_deleted {"label":"Child"}']);
});

test('a step dropped on another tab takes its place', () => {
  const builder = store();
  stepDragProps(builder, 0).onDragStart(dragEvent());
  const over = dragEvent();
  stepDragProps(builder, 1).onDragOver(over);

  assert.equal(over.prevented, true);
  assert.equal(stepDropKind(builder, 1), 'step');
  stepDragProps(builder, 1).onDrop(dragEvent());

  assert.deepEqual(builder.value.map((step) => step.id), ['step-b', 'step-a']);
  assert.equal(builder.dragIndex, null);
});

test('a field dragged onto another step tab moves there', () => {
  const builder = store();
  fieldDragProps(builder, 1).onDragStart(dragEvent());
  stepDragProps(builder, 1).onDragOver(dragEvent());

  assert.equal(stepDropKind(builder, 1), 'field');
  stepDragProps(builder, 1).onDrop(dragEvent());

  assert.deepEqual(names(builder.value, 1), ['mail']);
  assert.equal(builder.fieldDrag, null);
});

test('a field dragged within its step marks where it lands', () => {
  const builder = store();
  fieldDragProps(builder, 0).onDragStart(dragEvent());
  fieldDragProps(builder, 2).onDragOver(dragEvent());

  assert.equal(isFieldDropTarget(builder, 2), true);
  assert.equal(isFieldDropTarget(builder, 0), false);
  fieldDragProps(builder, 2).onDrop(dragEvent());

  assert.deepEqual(names(builder.value), ['mail', 'people', 'name']);
});

test('a read-only builder offers nothing to drag', () => {
  const builder = store(steps(), { readOnly: true });

  assert.deepEqual(stepDragProps(builder, 0), {});
  assert.deepEqual(fieldDragProps(builder, 0), {});
});

test('what the site knows is named after its list until the editor names it', () => {
  const current = store([{ id: 'step-a', type: 'step', title: 'Details', fields: [{ id: 'f', type: 'known_answer', name: 'what_we_already_know', label: 'What we already know' }] }], { selectedField: 0 });
  const commands = new FieldCommands(current);
  const field = () => current.value[0].fields[0];

  commands.change('optionSource', 'shop_cart:products');
  assert.deepEqual([field().label, field().name, field().optionSource], ['The cart', 'the_cart', 'shop_cart:products']);
  commands.change('optionSource', 'customer:groups');
  assert.equal(field().label, 'The groups');
  commands.change('label', 'Reseller?');
  commands.change('optionSource', 'shop_cart:products');
  assert.equal(field().label, 'Reseller?');
});
