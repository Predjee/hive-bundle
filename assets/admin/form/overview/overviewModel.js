
const EDIT_VIEW = 'yiggle_hive.form_edit';

export const TAB_VIEWS = {
  steps: `${EDIT_VIEW}.steps`,
  settings: `${EDIT_VIEW}.details`,
  emails: `${EDIT_VIEW}.email`,
  payment: `${EDIT_VIEW}.payment`,
};

/** A kind with tabs of its own, such as the checkout, has them under a name of its own; without an *Overview* among them. */
const OWN_SCREEN = /^(yiggle_hive\.form_edit\.kind\..+)\.steps$/;

/** What the builder says by itself already. */
const SAID_BY_THE_BUILDER = ['changes_waiting', 'step_problems', 'no_steps'].map((key) => `yiggle_hive.form.overview.warnings.${key}`);

/** Of a form without an *Overview* tab, with links to its own tabs; one for the tab it stands on needs none. */
export function ownScreenWarnings(data, routeName) {
  const screen = OWN_SCREEN.exec(routeName ?? '')?.[1];
  if (!screen) {
    return [];
  }

  return warningsOf(data)
    .filter((warning) => !SAID_BY_THE_BUILDER.includes(warning.key))
    .map((warning) => {
      if (!Object.values(TAB_VIEWS).includes(warning.view)) {
        return warning;
      }

      return { ...warning, view: warning.view === TAB_VIEWS.steps ? null : warning.view.replace(EDIT_VIEW, screen) };
    });
}

export const isOwnScreen = (routeName) => OWN_SCREEN.test(routeName ?? '');

export const SUBMISSIONS_VIEW = `${EDIT_VIEW}.submissions`;

const TAB_ORDER = ['settings', 'emails', 'payment'];

/** `null` for a tab the overview cannot link to, such as a host's own tab. */
export function viewOf(tab) {
  return Object.prototype.hasOwnProperty.call(TAB_VIEWS, tab) ? TAB_VIEWS[tab] : null;
}

/** Bundle tabs first: `[{ tab, sections: [{ section, key, parameters }] }]`. */
export function summaryGroups(summaries) {
  if (summaries === null || typeof summaries !== 'object') {
    return [];
  }

  const rank = (tab) => (TAB_ORDER.includes(tab) ? TAB_ORDER.indexOf(tab) : TAB_ORDER.length);
  const tabs = Object.keys(summaries).sort((a, b) => rank(a) - rank(b) || a.localeCompare(b));

  return tabs
    .map((tab) => ({
      tab,
      sections: Object.entries(summaries[tab] ?? {})
        .filter(([, summary]) => typeof summary?.key === 'string' && summary.key !== '')
        .map(([section, summary]) => ({ section, key: summary.key, parameters: plainObject(summary.parameters) })),
    }))
    .filter((group) => group.sections.length > 0);
}

/** `view` is `null` for an unknown tab; `attributes` is set for a view outside the form (e.g. the shop settings). */
export function warningsOf(data) {
  const warnings = Array.isArray(data?.warnings) ? data.warnings : [];

  return warnings
    .filter((warning) => typeof warning?.key === 'string' && warning.key !== '')
    .map((warning) => ({
      key: warning.key,
      parameters: plainObject(warning.parameters),
      view: typeof warning.view === 'string' ? warning.view : viewOf(warning.tab),
      attributes: typeof warning.view === 'string' ? plainObject(warning.attributes) : null,
      section: typeof warning.section === 'string' ? warning.section : null,
    }));
}

export const isEmptyForm = (data) => data?.hasSteps !== true;

/** `null` when the server sent none. */
export function registrationsOf(data) {
  const block = data?.blocks?.registrations;
  if (!Number.isInteger(block?.taken)) {
    return null;
  }

  return { taken: block.taken, max: Number.isInteger(block.max) ? block.max : null };
}

/** `null` when the user may not see submissions. */
export function latestSubmissionsOf(data) {
  const block = data?.blocks?.latestSubmissions;
  if (!block || !Array.isArray(block.items)) {
    return null;
  }

  return { total: Number.isInteger(block.total) ? block.total : block.items.length, items: block.items };
}

function plainObject(value) {
  return value !== null && typeof value === 'object' && !Array.isArray(value) ? value : {};
}
