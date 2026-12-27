import React from 'react';
import { action, extendObservable, observable, reaction, toJS } from 'mobx';
import { observer } from 'mobx-react';
import jexl from 'jexl';
import { Loader } from 'sulu-admin-bundle/components';
import { FormInspector, conditionDataProviderRegistry, resourceFormStoreFactory, withToolbar } from 'sulu-admin-bundle/containers';
import { withSidebar } from 'sulu-admin-bundle/containers/Sidebar';
import { translate } from 'sulu-admin-bundle/utils';
import { takeOpenRequestAmong } from '../sectionRequest';
import { DocumentFrame } from '../ui';
import LeaveDialog from './LeaveDialog';
import LeaveGuard from './LeaveGuard';
import SaveBar from './SaveBar';
import SaveFeedback from './SaveFeedback';
import SectionScrollSpy from './SectionScrollSpy';
import SettingsIndex from './SettingsIndex';
import SettingsSection from './SettingsSection';
import { canSave, fetchSchema, routerAttributeOptions, toolbarActionsOf } from './settingsRoute';
import { backButtonOf, localeChoiceOf } from './documentToolbar';
import { missingDefaults } from './fieldModel';
import settingsSectionRegistry from './settingsSectionRegistry';
import { isReadOnly, requestedSectionId, saveState, sectionId } from './documentModel';
import { documentOverview } from './documentOverview';
import documentPreview from './documentPreview';
import styles from './SettingsDocument.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.settings.${key}`, parameters);
const extensionOf = (sectionKey) => settingsSectionRegistry.get(sectionKey);

const evaluate = (expression, data) => jexl.evalSync(expression, data);

/**
 * Sulu keeps the data: the resource store of the surrounding tabs, and its form store for changes, validation and
 * saving; this view draws the sections from the settings schema and owns the save flow. `toolbarActions` work as on
 * Sulu's form view: `sulu_admin.save` turns on saving, without it the document is read-only. An add view names its
 * `editView`, opened with the new id after the first save.
 */
class SettingsDocument extends React.Component {
  constructor(props) {
    super(props);

    extendObservable(this, {
      schema: null,
      failed: false,
      saved: {},
    // The schema never changes. Observable, its lists would be no arrays to the sections that read their own choices.
    }, { schema: observable.ref });

    const { resourceStore, router } = props;
    const { formKey, routerAttributesToFormRequest, routerAttributesToFormMetadata } = router.route.options;
    this.metadataOptions = routerAttributeOptions(routerAttributesToFormMetadata, router.attributes);
    this.formStore = resourceFormStoreFactory.createFromResourceStore(
      resourceStore,
      formKey,
      routerAttributeOptions(routerAttributesToFormRequest, router.attributes),
      this.metadataOptions,
    );
    this.formInspector = new FormInspector(this.formStore);
    this.root = React.createRef();
    this.feedback = new SaveFeedback();
    this.scrollSpy = new SectionScrollSpy();
    this.leaveGuard = new LeaveGuard(() => this.formStore.dirty && this.props.router.route === this.props.route);

    this.canSave = canSave(router.route);
    this.toolbarActions = toolbarActionsOf(router, this.formStore, this, resourceStore);
  }

  componentDidMount() {
    const { router } = this.props;
    const { formKey } = router.route.options;
    fetchSchema(formKey, this.metadataOptions, this.props.resourceStore.locale?.get())
      .then(action((schema) => {
        this.schema = schema;
      }))
      .catch(action(() => {
        this.failed = true;
      }));

    this.snapshotDisposer = reaction(
      () => this.formStore.loading,
      (loading) => !loading && this.snapshot(),
      { fireImmediately: true },
    );
    this.defaultsDisposer = reaction(
      () => this.schema !== null && !this.formStore.loading,
      (ready) => ready && this.fillDefaults(),
    );
    this.routeHookDisposer = router.addUpdateRouteHook(this.leaveGuard.check);
  }

  componentDidUpdate() {
    this.scrollSpy.attach(this.root.current);
    this.jumpToRequestedSection();
  }

  componentWillUnmount() {
    this.snapshotDisposer?.();
    this.defaultsDisposer?.();
    this.routeHookDisposer?.();
    this.scrollSpy.detach();
    this.feedback.dispose();
    this.toolbarActions.forEach((toolbarAction) => toolbarAction.destroy());
    this.formStore.destroy();
  }

  get sections() {
    return this.schema?.sections ?? [];
  }

  // Plain, as an observable list is no array to the condition language: `x in list` would never hold.
  get conditionData() {
    const data = toJS(this.formStore.data);

    return Object.assign(data, ...conditionDataProviderRegistry.getAll().map((provider) => provider(data, '', this.formInspector)));
  }

  jumpToRequestedSection() {
    if (this.jumped || !this.schema || this.formStore.loading) {
      return;
    }
    this.jumped = true;
    const requested = takeOpenRequestAmong(this.sections.map((section) => section.key));
    const id = requested === null ? null : requestedSectionId(this.sections, requested);
    if (id) {
      window.requestAnimationFrame(() => this.scrollSpy.jumpTo(id));
    }
  }

  fillDefaults() {
    Object.entries(missingDefaults(toJS(this.sections), toJS(this.formStore.data)))
      .forEach(([name, value]) => this.formStore.change(name, value, { isDefaultValue: true }));
  }

  snapshot = action(() => {
    this.saved = toJS(this.formStore.data);
    this.feedback.reset();
  });

  focusField(name) {
    const field = this.root.current?.querySelector(`[data-field="${CSS.escape(name)}"]`);
    const focusable = field?.querySelector('input, select, textarea, button, [contenteditable="true"], [tabindex]:not([tabindex="-1"])');
    field?.scrollIntoView({ block: 'center' });
    focusable?.focus();
  }

  save = () => {
    this.feedback.setServerError(null);

    const { resourceStore, router } = this.props;
    const { editView } = router.route.options;

    return this.formStore.save()
      .then(() => {
        this.snapshot();
        this.feedback.saved();
        if (editView && resourceStore.id) {
          router.navigate(editView, { id: resourceStore.id, locale: resourceStore.locale?.get() });
        }
      })
      .catch((error) => {
        const field = this.feedback.failed(error, this.sections, this.formStore.errors);
        if (field) {
          this.focusField(field);
        }
      });
  };

  undo = () => {
    this.props.resourceStore.reload();
    this.feedback.undone();
  };

  get visibleErrors() {
    return this.feedback.visibleErrors(toJS(this.formStore.errors));
  }

  renderSection(section, index, notes, data) {
    return h(SettingsSection, {
      key: sectionId(section, index),
      section,
      index,
      data,
      evaluate,
      readOnly: !this.canSave || isReadOnly(section, this.formStore.data),
      notes,
      addons: (typeof section.key === 'string' ? extensionOf(section.key)?.addons : null) ?? {},
      errors: this.visibleErrors,
      serverError: this.feedback.serverError,
      formStore: this.formStore,
      formInspector: this.formInspector,
      router: this.props.router,
      onFinish: this.feedback.finishField,
    });
  }

  render() {
    if (this.failed) {
      return h('p', { role: 'alert' }, t('load_error'));
    }
    if (!this.schema || this.formStore.loading) {
      return h(Loader);
    }

    const data = toJS(this.formStore.data);
    const conditionData = this.conditionData;
    const { changed, notes, entries } = documentOverview(this.sections, {
      data,
      saved: this.saved,
      conditionData,
      visibleErrors: this.visibleErrors,
      serverErrorField: this.feedback.serverError?.field ?? null,
    }, extensionOf, evaluate);

    // An index of one entry only takes width; untitled sections have none, so it counts the titled ones.
    return h(React.Fragment, null,
      h(DocumentFrame, {
        ref: this.root,
        'data-hive-screen': 'settings',
        index: entries.length < 2 ? null : h(SettingsIndex, { entries, current: this.scrollSpy.current ?? entries[0]?.id, onJump: this.scrollSpy.jumpTo }),
        footer: this.canSave
          ? h(SaveBar, {
            state: saveState(changed.size, !this.formStore.id),
            changedCount: changed.size,
            saving: this.formStore.saving,
            justSaved: this.feedback.justSaved,
            onSave: this.save,
            onUndo: this.undo,
          })
          : null,
      }, this.sections.map((section, index) => this.renderSection(section, index, notes, conditionData))),
      this.toolbarActions.map((toolbarAction, index) => toolbarAction.getNode(index)),
      h(LeaveDialog, { guard: this.leaveGuard }));
  }
}

// Saving lives in the document's save bar; the toolbar keeps the screen's other actions and Sulu's error list.
export default withToolbar(withSidebar(observer(SettingsDocument), documentPreview), function () {
  const { locales, resourceStore, router } = this.props;

  return {
    backButton: backButtonOf(router, resourceStore),
    locale: localeChoiceOf(router, resourceStore, locales),
    errors: this.feedback.errors,
    items: this.toolbarActions
      .map((toolbarAction) => toolbarAction.getToolbarItemConfig())
      .filter((item) => item != null),
  };
});
