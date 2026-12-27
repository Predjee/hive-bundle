// No React or Sulu, so node tests cover it.

/** One letter finds everybody. */
export const canSearch = (term) => term.trim().length >= 2;

export const peopleEndpoint = (term) => `/admin/api/hive/people?search=${encodeURIComponent(term.trim())}`;

export const mergeEndpoint = (contactId) => `/admin/api/hive/contacts/${encodeURIComponent(contactId)}/merge`;

export const mailConsentEndpoint = (contactId) => `/admin/api/hive/contacts/${encodeURIComponent(contactId)}/mail-consent`;

export const personalDataEndpoint = (contactId) => `/admin/api/hive/contacts/${encodeURIComponent(contactId)}/personal-data`;

/** What may be chosen: everybody found but the contact itself, whose id Sulu's router reads as a number. */
export const choicesOf = (data, exceptId = null) => (Array.isArray(data?.people) ? data.people : []).filter((person) => String(person.id) !== String(exceptId));
