import { blockPreviewTransformerRegistry, fieldRegistry, viewRegistry } from 'sulu-admin-bundle/containers';
import { formToolbarActionRegistry } from 'sulu-admin-bundle/views';
import StepsBuilder from './builder/StepsBuilder';
import ConditionBlockPreviewTransformer from './ConditionBlockPreviewTransformer';
import MoneyBlockPreviewTransformer from './MoneyBlockPreviewTransformer';
import ConditionBuilder from './ConditionBuilder';
import FormulaField from './FormulaField';
import CopyFormToolbarAction from './CopyFormToolbarAction';
import FormPreviewToolbarAction from './FormPreviewToolbarAction';
import FormSaveBarToolbarAction from './FormSaveBarToolbarAction';
import MoneySetting from './builder/MoneySetting';
import OptionCapacityField from './builder/OptionCapacityField';
import { MONEY_SETTING, SWITCH_SETTING } from './builder/settingsGroups';
import SwitchSetting from './builder/SwitchSetting';
import FormsView from './list/FormsView';
import FormOverview from './overview/FormOverview';
import settingsSectionRegistry from '../shared/settings/settingsSectionRegistry';
import { FORM_SETTINGS_EXTENSIONS } from './settings/formSettingsExtensions';
import PlacesLine from './settings/PlacesLine';
import UuidField from './UuidField';
import FormVersionsToolbarAction from './versions/FormVersionsToolbarAction';

export function registerForm() {
  fieldRegistry.add('hive_condition', ConditionBuilder);
  fieldRegistry.add('hive_formula', FormulaField);
  fieldRegistry.add('hive_uuid', UuidField);
  fieldRegistry.add('hive_option_capacity', OptionCapacityField);
  fieldRegistry.add('hive_steps_builder', StepsBuilder);
  fieldRegistry.add(SWITCH_SETTING, SwitchSetting);
  fieldRegistry.add(MONEY_SETTING, MoneySetting);
  viewRegistry.add('yiggle_hive.form_overview', FormOverview);
  viewRegistry.add('yiggle_hive.forms_workspace', FormsView);
  formToolbarActionRegistry.add('yiggle_hive.form_preview', FormPreviewToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.copy_form', CopyFormToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.form_save_bar', FormSaveBarToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.form_versions', FormVersionsToolbarAction);
  blockPreviewTransformerRegistry.add('hive_condition', new ConditionBlockPreviewTransformer(), 2048);
  blockPreviewTransformerRegistry.add('hive_money', new MoneyBlockPreviewTransformer(), 512);
  Object.entries(FORM_SETTINGS_EXTENSIONS).forEach(([sectionKey, extension]) => {
    settingsSectionRegistry.add(sectionKey, sectionKey === 'form.registering'
      ? { ...extension, addons: { maxRegistrations: PlacesLine } }
      : extension);
  });
}
