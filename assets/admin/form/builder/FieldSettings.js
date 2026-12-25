import React from 'react';
import { observer } from 'mobx-react';
import { Renderer } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { settingsGroups } from './settingsGroups';
import { Button, Note, SectionHeader } from '../../shared/ui';
import { FieldTile } from './BuilderVisuals';
import styles from './FieldSettings.scss';
import { readOnlyGroup } from './readOnlyGroup';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.form.builder.${key}`, parameters);

/**
 * Checkboxes render as switches and amounts in the form's `currency`. `schema` is `null` for a field type that is not
 * registered: its settings are kept, not editable. `type` is the row's `{typeLabel, icon, category}`; `nameSetting` is
 * shown first under *Advanced*; `notice` is an optional line above the settings.
 */
function FieldSettings({ field, type, notice = null, backLabel, schema, schemaPath, dataPath, data, error, formInspector, router, showAllErrors, nameSetting, currency, locale, sellsToBusinesses, onChange, onFinish, onBack, disabled = false }) {
  const groups = schema ? settingsGroups(schema, { currency, locale, sellsToBusinesses }) : [];

  return h('div', { className: styles.settings },
    h('div', { className: styles.back }, h(Button, { variant: 'ghost', small: true, icon: 'chevronLeft', onClick: onBack }, backLabel ?? t('step_settings'))),
    h('div', { className: styles.type },
      h(FieldTile, { icon: type.icon, category: type.category }),
      h('p', { className: styles.typeText },
        h('span', { className: styles.typeName }, type.typeLabel),
        h('span', { className: styles.typeHint }, schema ? t('field_type_fixed') : t('unknown_field_type')))),
    notice ? h('div', { role: 'status', className: styles.notice }, h(Note, { tone: 'attention' }, notice)) : null,
    readOnlyGroup(disabled, groups.map((group) => h('section', { key: group.key, 'aria-labelledby': `hive-builder-settings-${group.key}`, className: styles.group },
      h(SectionHeader, { id: `hive-builder-settings-${group.key}`, title: t(`settings_group.${group.key}`) }),
      group.name ? nameSetting : null,
      Object.keys(group.schema).length === 0 ? null : h(Renderer, {
        // Conditions of a setting name the field's other settings, and Sulu evaluates them against this.
        data: { ...data, ...field },
        dataPath,
        errors: error ?? undefined,
        formInspector,
        onChange,
        onFieldFinish: onFinish,
        onSuccess: undefined,
        router,
        schema: group.schema,
        schemaPath,
        showAllErrors,
        value: field,
      })))),
  );
}

export default observer(FieldSettings);
