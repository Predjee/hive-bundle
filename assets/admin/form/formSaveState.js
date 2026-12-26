// No React or Sulu, so node tests cover it.

const PREFIX = 'yiggle_hive.form.save_bar.';

/**
 * How the steps of a form save. Offline there is one way; online the editor chooses whether visitors get the changes, and
 * what waits can go live without another change. The label is null for the usual *Save*.
 */
export function formSaveState({ status, changesWaiting }, dirty) {
  if (status !== 'online') {
    return { publishes: false, label: null, waiting: false };
  }
  const waiting = changesWaiting === true;

  return { publishes: true, label: `${PREFIX}${waiting && !dirty ? 'publish_only' : 'publish'}`, waiting: waiting && !dirty };
}

export const DRAFT_LABEL = `${PREFIX}draft`;

export const WAITING_STATE = { key: `${PREFIX}waiting`, parameters: {} };
