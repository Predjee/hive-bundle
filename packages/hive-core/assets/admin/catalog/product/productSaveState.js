// No React or Sulu, so node tests cover it.

/**
 * How a product saves. Whoever may publish chooses whether visitors get the changes; everybody else prepares them. What
 * was prepared can go live, or be thrown away, without another change.
 */
export function productSaveState({ id, draftSavedAt, mayPublish }, dirty) {
  if (!id) {
    return { primary: { label: null, action: undefined }, secondary: null, state: null, canSave: false };
  }
  const waiting = !!draftSavedAt && !dirty;
  const discard = waiting ? { label: 'yiggle_hive.catalog.draft.discard', action: 'discard' } : null;
  if (mayPublish === false) {
    return { primary: { label: 'yiggle_hive.catalog.draft.prepare', action: 'draft' }, secondary: discard, state: waiting ? 'yiggle_hive.catalog.draft.waits_for_approval' : null, canSave: false };
  }

  return {
    primary: { label: waiting ? 'yiggle_hive.catalog.draft.publish_only' : 'yiggle_hive.catalog.draft.publish', action: 'publish' },
    secondary: discard ?? { label: 'yiggle_hive.catalog.draft.save_only', action: 'draft' },
    state: waiting ? 'yiggle_hive.catalog.draft.waiting' : null,
    canSave: waiting,
  };
}
