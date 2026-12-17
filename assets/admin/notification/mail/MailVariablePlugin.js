import { Command, Plugin } from '@ckeditor/ckeditor5-core';
import { Widget, toWidget, viewToModelPositionOutsideModelElement } from '@ckeditor/ckeditor5-widget';
import classes from './MailVariablePlugin.scss';

const ATTRIBUTE = 'data-hive-variable';
const labels = new Map();

// Other editors never contain variables.
export function setVariableLabels(next) {
  labels.clear();
  next.forEach((label, name) => labels.set(name, label));
}

const labelFor = (name) => {
  const [variable, fallback] = name.split('|');
  const label = labels.get(variable) ?? variable;

  return fallback === undefined ? label : `${label} / ${fallback}`;
};

class InsertVariableCommand extends Command {
  execute({ name }) {
    const model = this.editor.model;
    model.change((writer) => {
      const variable = writer.createElement('hiveVariable', { name });
      model.insertObject(variable, null, null, { setSelection: 'after' });
    });
  }

  refresh() {
    const model = this.editor.model;
    this.isEnabled = model.schema.checkChild(model.document.selection.focus.parent, 'hiveVariable');
  }
}

// The stored HTML keeps the token, so the server renders it unchanged.
export default class MailVariablePlugin extends Plugin {
  static get requires() {
    return [Widget];
  }

  static get pluginName() {
    return 'YiggleMailVariable';
  }

  init() {
    const editor = this.editor;

    editor.model.schema.register('hiveVariable', {
      inheritAllFrom: '$inlineObject',
      allowAttributes: ['name'],
    });

    editor.conversion.for('upcast').elementToElement({
      view: { name: 'span', attributes: { [ATTRIBUTE]: true } },
      model: (viewElement, { writer }) => writer.createElement('hiveVariable', { name: viewElement.getAttribute(ATTRIBUTE) }),
    });

    editor.conversion.for('editingDowncast').elementToElement({
      model: 'hiveVariable',
      view: (modelItem, { writer }) => {
        const name = modelItem.getAttribute('name');
        const chip = writer.createContainerElement('span', { class: classes.chip, [ATTRIBUTE]: name, title: `{{${name}}}` });
        writer.insert(writer.createPositionAt(chip, 0), writer.createText(labelFor(name)));

        return toWidget(chip, writer);
      },
    });

    editor.conversion.for('dataDowncast').elementToElement({
      model: 'hiveVariable',
      view: (modelItem, { writer }) => {
        const name = modelItem.getAttribute('name');
        const span = writer.createContainerElement('span', { [ATTRIBUTE]: name });
        writer.insert(writer.createPositionAt(span, 0), writer.createText(`{{${name}}}`));

        return span;
      },
    });

    editor.editing.mapper.on('viewToModelPosition', viewToModelPositionOutsideModelElement(editor.model, (viewElement) => viewElement.hasAttribute(ATTRIBUTE)));
    editor.commands.add('insertFwVariable', new InsertVariableCommand(editor));
  }
}
