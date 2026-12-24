// No React or Sulu, so node tests cover it.

/** Where search engines start cutting a title and a description off. */
export const TITLE_LIMIT = 60;
export const DESCRIPTION_LIMIT = 160;

const text = (value) => (typeof value === 'string' ? value.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim() : '');

/** The URL part a name becomes, as the site makes it. */
export function slugOf(name) {
  return text(name).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

/**
 * The search result a page gets from the form as it is: its own title and description, else the name and the
 * description the page falls back to, with their lengths and whether search engines would cut them off.
 */
export function snippetOf(data, { titleField, descriptionField, slugField = 'seoSlug' }) {
  const ownTitle = text(data?.seoTitle);
  const ownDescription = text(data?.seoDescription);
  const title = ownTitle || text(data?.[titleField]);
  const description = ownDescription || text(descriptionField ? data?.[descriptionField] : '');

  return {
    title,
    description,
    path: slugOf(data?.[slugField]) || slugOf(text(data?.[titleField])),
    titleLength: title.length,
    descriptionLength: description.length,
    titleTooLong: title.length > TITLE_LIMIT,
    descriptionTooLong: description.length > DESCRIPTION_LIMIT,
    usesName: ownTitle === '',
    hidden: data?.seoNoIndex === true,
  };
}
