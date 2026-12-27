import React from 'react';
import { toJS } from 'mobx';
import { observer } from 'mobx-react';
import { Input } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import { Button, MenuGroup, Note, Popover } from '../shared/ui';
import { insertAt } from '../shared/insertAt';
import { earlierNames, formulaProblem, positionOf } from './builder/formulas';
import classes from './FormulaField.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.form.field.calculation.${key}`);

/** The editor picks questions by their label; the formula holds their names. */
class FormulaField extends React.Component {
  input = null;

  setInput = (input) => {
    this.input = input;
  };

  insert(name) {
    const { onChange, onFinish, value } = this.props;
    const start = this.input?.selectionStart ?? (value ?? '').length;
    const space = /[^\s(]$/.test((value ?? '').slice(0, start)) ? ' ' : '';
    const { value: next, cursor } = insertAt(value, `${space}{${name}}`, start, this.input?.selectionEnd);
    onChange(next);
    onFinish();
    requestAnimationFrame(() => {
      this.input?.focus();
      this.input?.setSelectionRange(cursor, cursor);
    });
  }

  get questions() {
    const { dataPath, formInspector } = this.props;
    const at = positionOf(dataPath);

    return at ? earlierNames(toJS(formInspector.getValueByPath('/steps')) ?? [], at) : [];
  }

  renderPicker(questions) {
    const button = (close) => ({ name, label }) => h(Button, {
      key: name,
      variant: 'ghost',
      small: true,
      onClick: () => {
        close(false);
        this.insert(name);
      },
    }, label);
    const sums = questions.filter(({ sum }) => sum);

    return h(Popover, { label: t('insert'), icon: 'plus', menu: true }, ({ close }) => [
      ...questions.filter(({ sum }) => !sum).map(button(close)),
      ...(sums.length > 0 ? [h(MenuGroup, { key: 'group:sums', title: t('sums') }), ...sums.map(button(close))] : []),
    ]);
  }

  render() {
    const { dataPath, disabled, onChange, onFinish, value } = this.props;
    const questions = this.questions;
    const problem = formulaProblem(value, questions.map(({ name }) => name));

    return h('div', { className: classes.field },
      h(Input, { id: dataPath, disabled: !!disabled, inputRef: this.setInput, onBlur: onFinish, onChange, value: value ?? '' }),
      questions.length > 0 && !disabled ? this.renderPicker(questions) : null,
      questions.length === 0 ? h(Note, { tone: 'info' }, t('no_questions')) : null,
      problem && problem !== 'empty' ? h('div', { role: 'status' }, h(Note, { tone: 'attention' }, problem === 'unknown' ? t('unknown') : t('unreadable'))) : null);
  }
}

export default observer(FormulaField);
