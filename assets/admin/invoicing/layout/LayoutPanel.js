import React from 'react';
import { Badge, Note, PillChoices, Select, TextInput } from '../../shared/ui';
import { serverLabel, t } from './editorText';
import { BlockSettingField, Field, LocalizedTextField } from './LayoutFields';
import fieldStyles from './LayoutFields.scss';
import styles from './LayoutPanel.scss';
import LogoField from './LogoField';
import { PANEL_TABS, accentColorProblem, blockOf, missingRequiredBlocks, paletteBlocks, placementAt } from './invoiceLayoutState';

const h = React.createElement;

const tabId = (tab) => `yh-il-tab-${tab}`;
const panelId = (tab) => `yh-il-tabpanel-${tab}`;

function Tabs({ current, onChange }) {
  // WAI-ARIA tabs: one tab stop, arrow keys move between them.
  const handleKeyDown = (event) => {
    const index = PANEL_TABS.indexOf(current);
    const next = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: PANEL_TABS.length - 1 }[event.key];
    if (next === undefined) {
      return;
    }
    event.preventDefault();
    const tab = PANEL_TABS[(next + PANEL_TABS.length) % PANEL_TABS.length];
    onChange(tab);
    document.getElementById(tabId(tab))?.focus();
  };

  return h('div', { className: styles.tabs, role: 'tablist', 'aria-label': t('panel'), onKeyDown: handleKeyDown },
    PANEL_TABS.map((tab) => h('button', {
      key: tab,
      id: tabId(tab),
      type: 'button',
      role: 'tab',
      className: styles.tab,
      'aria-selected': tab === current ? 'true' : 'false',
      'aria-controls': panelId(tab),
      tabIndex: tab === current ? 0 : -1,
      onClick: () => onChange(tab),
    }, t(`tab_${tab}`))));
}

function AccentColorField({ value, serverError, readOnly, onChange }) {
  const [draft, setDraft] = React.useState(value);
  React.useEffect(() => setDraft(value), [value]);
  const problem = accentColorProblem(draft);
  const error = problem ? t(`accent_color_${problem}`) : serverError;
  const apply = (hex) => {
    setDraft(hex);
    if (accentColorProblem(hex) !== 'format') {
      onChange(hex.toUpperCase());
    }
  };

  return h(Field, { id: 'yh-il-accent', label: t('accent_color'), help: t('accent_color_help'), error },
    h('div', { className: styles.color },
      h('input', {
        type: 'color',
        className: styles.swatch,
        value: problem === 'format' ? value : draft,
        disabled: readOnly,
        'aria-label': t('accent_color_pick'),
        onChange: (event) => apply(event.target.value),
      }),
      h(TextInput, {
        id: 'yh-il-accent',
        value: draft,
        readOnly,
        maxLength: 7,
        spellCheck: false,
        'aria-invalid': error ? 'true' : undefined,
        onChange: (event) => apply(event.target.value.trim()),
      }),
      problem === 'format' ? null : h('span', { className: styles.sample, style: { '--hive-sample': draft }, 'aria-hidden': 'true' }, 'Aa')));
}

function LookTab({ data, definition, logo, logoMedia, violations, readOnly, onStyle, onBodyMode, onLogo }) {
  const { style } = definition;

  return h('div', { className: styles.fields },
    h(LogoField, { logo, hasSavedLogo: data.layout.hasLogo, media: logoMedia, readOnly, error: violations['style.logo'], onChange: onLogo }),
    h(AccentColorField, { value: style.accentColor, serverError: violations['style.accentColor'], readOnly, onChange: (hex) => onStyle('accentColor', hex) }),
    h(PillChoices, {
      name: 'yh-il-font',
      legend: t('font'),
      value: style.font,
      disabled: readOnly,
      choices: data.fonts.map((font) => ({ value: font.value, label: serverLabel(font.label) })),
      onChange: (font) => onStyle('font', font),
    }),
    h('div', { className: fieldStyles.field },
      h(PillChoices, {
        name: 'yh-il-body-mode',
        legend: t('body_mode'),
        value: definition.bodyMode,
        disabled: readOnly,
        choices: data.bodyModes.map((mode) => ({ value: mode.value, label: serverLabel(mode.label) })),
        onChange: onBodyMode,
      }),
      h('p', { className: fieldStyles.help }, t('body_mode_help'))),
    h(LocalizedTextField, {
      id: 'yh-il-footer',
      label: t('footer_text'),
      help: t('footer_text_help'),
      error: violations['style.footerText'],
      value: style.footerText,
      locales: data.locales,
      multiline: true,
      readOnly,
      onChange: (texts) => onStyle('footerText', texts),
    }));
}

function BlocksTab({ data, definition, readOnly, onAdd, onDragStart, onDragEnd }) {
  const missing = missingRequiredBlocks(data, definition);
  const palette = paletteBlocks(data, definition);

  return h('div', { className: styles.fields },
    missing.length > 0 ? h(Note, { tone: 'attention' }, t('missing_required', { blocks: missing.map((block) => serverLabel(block.label)).join(', ') })) : null,
    palette.length === 0
      ? h('p', { className: fieldStyles.help }, t('palette_empty'))
      : h(React.Fragment, null,
        h('p', { className: fieldStyles.help }, t(readOnly ? 'palette_help_read_only' : 'palette_help')),
        h('ul', { className: styles.palette }, palette.map((block) => h('li', {
          key: block.key,
          className: styles.item,
          draggable: readOnly ? undefined : 'true',
          onDragStart: readOnly ? undefined : (event) => {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', block.key);
            onDragStart({ key: block.key, from: null });
          },
          onDragEnd,
        },
        h('span', { className: styles.name },
          serverLabel(block.label),
          block.required ? h(Badge, { tone: 'warning' }, t('required')) : null),
        readOnly ? null : h(Select, {
          shape: 'pill',
          'aria-label': t('add_to', { block: serverLabel(block.label) }),
          placeholder: t('add_to_placeholder'),
          value: null,
          items: data.zones.filter((zone) => block.zones.includes(zone.key)).map((zone) => ({ value: zone.key, label: serverLabel(zone.label) })),
          onChange: (zone) => onAdd(block.key, zone),
        }))))));
}

function SelectedTab({ data, definition, selected, violations, readOnly, onSetting }) {
  const placement = placementAt(definition, selected);
  if (!placement) {
    return h('p', { className: fieldStyles.help }, t('selected_none'));
  }
  const block = blockOf(data, placement.block);
  if (!block) {
    return h(Note, { tone: 'attention' }, t('unavailable_block_help'));
  }
  const prefix = `zones.${selected.zone}.${selected.index}.settings.`;

  return h('div', { className: styles.fields },
    h('h3', { className: styles.title }, serverLabel(block.label)),
    block.required ? h(Note, null, t('required_help')) : null,
    block.settings.length === 0
      ? h('p', { className: fieldStyles.help }, t('selected_no_settings'))
      : block.settings.map((setting) => h(BlockSettingField, {
        key: setting.name,
        setting,
        value: placement.settings[setting.name],
        locales: data.locales,
        readOnly,
        error: violations[prefix + setting.name],
        onChange: (value) => onSetting(selected, setting.name, value),
      })));
}

export default function LayoutPanel(props) {
  const { tab, onTab } = props;
  const content = { look: LookTab, blocks: BlocksTab, selected: SelectedTab }[tab];

  return h('div', { className: styles.panel },
    h(Tabs, { current: tab, onChange: onTab }),
    h('div', { id: panelId(tab), role: 'tabpanel', 'aria-labelledby': tabId(tab), tabIndex: 0 }, h(content, props)));
}
