// What the help panel shows, from the screen's sections and the answer of the help route. Free of React and Sulu, so
// node tests cover it.

/** The request for a screen's help; the id of what it was opened for, if any. */
export function helpUrl(view, attributes = {}) {
  const id = attributes?.id;
  const query = typeof id === 'string' && id !== '' ? `?id=${encodeURIComponent(id)}` : '';

  return `/admin/api/hive/help/${encodeURIComponent(view)}${query}`;
}

/** The sections of a settings document with a title, in the order the screen shows them; `idOf` names their anchor. */
export function outlineOf(sections, idOf) {
  return (sections ?? [])
    .map((section, index) => ({ id: idOf(section, index), title: section?.title ?? '', help: section?.help ?? '' }))
    .filter((entry) => entry.title !== '');
}

/** Facts as the route gave them, a link only when it names a view. */
export function factsOf(answer) {
  return (Array.isArray(answer?.facts) ? answer.facts : [])
    .filter((fact) => typeof fact?.key === 'string')
    .map((fact) => ({
      key: fact.key,
      parameters: fact.parameters ?? {},
      swatch: typeof fact.swatch === 'string' ? fact.swatch : null,
      link: typeof fact.link?.view === 'string' ? { view: fact.link.view, label: fact.link.label ?? '', attributes: fact.link.attributes ?? {} } : null,
    }));
}

/** What the screen is for, or null when nobody wrote it, such as for a form kind of the project itself. */
export function introOf(answer, translate) {
  const key = answer?.intro;
  const text = typeof key === 'string' && key !== '' ? translate(key) : null;

  return text === key ? null : text;
}

export function topicsOf(answer) {
  return (Array.isArray(answer?.topics) ? answer.topics : [])
    .filter((topic) => typeof topic?.title === 'string' && Array.isArray(topic.steps));
}

/** The view a screen's Help action names in its route options, for a view type that draws its own toolbar. */
export function helpViewOf(toolbarActions, actionType) {
  const action = (toolbarActions ?? []).find((entry) => entry?.type === actionType);

  return typeof action?.options?.view === 'string' ? action.options.view : null;
}
