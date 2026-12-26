const TONES = ['info', 'pending', 'problem'];

const isText = (value) => typeof value === 'string';
const isList = (value) => Array.isArray(value);

// So data the pane does not understand is skipped rather than shown raw.
const validators = {
  notice: (section) => isText(section.text) && TONES.includes(section.tone),
  goods: (section) => isList(section.items) && section.items.every((item) => isText(item?.label) && Number.isInteger(item.quantity)),
  answers: (section) => isList(section.steps),
  money: (section) => isList(section.lines) && isText(section.total),
  documents: (section) => isList(section.items) && section.items.every((item) => isText(item?.label)),
  history: (section) => isList(section.events),
};

export const sectionTypes = () => Object.keys(validators);

/** In the server's order, each with a stable key. */
export function renderableSections(sections) {
  if (!isList(sections)) {
    return [];
  }

  return sections.flatMap((section, index) => {
    if (section === null || typeof section !== 'object' || !Object.hasOwn(validators, section.type)) {
      return [];
    }

    return validators[section.type](section) ? [{ key: `${section.type}-${index}`, section }] : [];
  });
}

const isPair = (item) => item !== null && typeof item === 'object' && isText(item.label) && isText(item.value);

/** Both an id and a label, with only string values. */
export function answerRows(answer) {
  const rows = answer?.rows;
  if (!isList(rows) || !rows.every((row) => isList(row) && row.every(isPair))) {
    return null;
  }

  return rows;
}

/**
 * A web address opens in a new tab, a path in the admin here; anything else, such as a script address, is no link. Neither is
 * the page the editor is on already, given as `current`.
 */
export function linkAttributes(link, current = '') {
  if (!isText(link?.label) || !isText(link?.url) || link.url === current.split('?')[0]) {
    return null;
  }
  if (link.url.startsWith('#/')) {
    return { href: link.url };
  }

  return /^https?:\/\//i.test(link.url) ? { href: link.url, target: '_blank', rel: 'noopener noreferrer' } : null;
}
