// What the index of a settings document shows: per section whether it changed, has errors or needs attention, its
// summary, and the notes under fields. Free of React and Sulu, so node tests cover it.

import {
  attentionSections, emptySections, errorSections, fieldNotes, indexEntries, liveSummaries, serverErrorTarget,
} from './documentModel.js';
import { changedSections } from './documentChanges.js';

/**
 * `data` is the form's data, `conditionData` the same with what condition providers add; `serverErrorField` names the
 * field a failed save pointed to.
 */
export function documentOverview(sections, { data, saved, conditionData, visibleErrors, serverErrorField = null, now = new Date() }, extensionOf, evaluate) {
  const changed = changedSections(sections, saved, data);
  const errors = errorSections(sections, visibleErrors);
  const target = serverErrorField === null ? null : serverErrorTarget(sections, { property: serverErrorField });
  if (target) {
    errors.add(target.sectionId);
  }
  const summaries = liveSummaries(sections, data, data._summaries, extensionOf);
  const attention = attentionSections(sections, data, summaries, extensionOf);
  const empty = emptySections(sections, conditionData, evaluate);

  return {
    changed,
    notes: fieldNotes(sections, data, extensionOf, now, saved),
    entries: indexEntries(sections, { changed, errors, attention, summaries }).filter((entry) => !empty.has(entry.id)),
  };
}
