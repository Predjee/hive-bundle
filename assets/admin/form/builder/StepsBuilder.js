import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { onSaveResult } from '../../shared/saveErrors';
import { EmptyState, VisuallyHidden } from '../../shared/ui';
import OwnScreenWarnings from '../overview/OwnScreenWarnings';
import BuilderDialogs from './BuilderDialogs';
import { ChangesWaitingNotice, MoveWarning } from './BuilderNotices';
import { itemKey } from './builderFocus';
import { t, tabId } from './builderParts';
import { selectedStep } from './builderState';
import BuilderStore from './BuilderStore';
import { AddField, FieldList } from './FieldList';
import Inspector from './Inspector';
import ProblemList from './ProblemList';
import StepHeader from './StepHeader';
import StepTabs from './StepTabs';
import classes from './builder.scss';

const h = React.createElement;

/** The form's steps and fields as one Sulu field type; the store holds what the editor has selected and open. */
class StepsBuilder extends React.Component {
  store = new BuilderStore(() => this.props, translate);

  stopSaveResult = () => {};

  root = null;

  componentDidMount() {
    const { formInspector } = this.props;
    this.stopSaveResult = onSaveResult(formInspector?.formStore, this.store.handleSaveResult);
    this.store.connect(formInspector);
  }

  componentDidUpdate() {
    this.store.focusIn(this.root);
  }

  componentWillUnmount() {
    this.stopSaveResult();
    this.store.disconnect(this.props.formInspector);
  }

  renderPanel(builder, step) {
    const { store } = this;

    return h('div', { role: 'tabpanel', id: 'hive-builder-step-panel', 'aria-labelledby': tabId(itemKey(step, builder.selectedStep)), className: classes.body },
      h('div', { className: classes.structure },
        h(StepHeader, { store, builder }),
        h('section', { 'aria-labelledby': 'hive-builder-fields', className: classes.fields },
          h('h4', { id: 'hive-builder-fields', className: classes.heading }, t('fields')),
          h(MoveWarning, { store }),
          h(FieldList, { store, builder }),
          h(AddField, { store, builder }))),
      h(Inspector, { store, builder }));
  }

  render() {
    const { store } = this;
    const builder = store.builder;
    const problems = store.problemsOf(builder.steps);
    const step = selectedStep(builder);
    const { announcement } = store;
    // Read, so a requested focus re-renders the builder and componentDidUpdate can move it.
    void store.focusRequest;

    return h('div', { className: classes.builder, 'data-hive-screen': 'builder', ref: (root) => { this.root = root; } },
      h(VisuallyHidden, { as: 'div', role: 'status' }, announcement ? h('span', { key: announcement.id }, announcement.text) : null),
      store.readOnly ? null : h(OwnScreenWarnings, { formInspector: this.props.formInspector, router: this.props.router }),
      h(ChangesWaitingNotice, { store }),
      h(ProblemList, { store, builder, problems }),
      h('div', { className: classes.card },
        h(StepTabs, { store, builder, problems }),
        step
          ? this.renderPanel(builder, step)
          : h(EmptyState, { title: t('no_steps_title'), text: store.readOnly ? null : t('no_steps') })),
      h(BuilderDialogs, { store, builder }),
    );
  }
}

export default observer(StepsBuilder);
