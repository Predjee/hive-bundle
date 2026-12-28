// No React or Sulu, so node tests cover it.
import { failureOf } from './workspace/listResponse.js';

const failures = new WeakMap();
const latest = new WeakMap();

/**
 * Notes against a list's rows whether its latest load failed and why, whenever earlier ones end, as Sulu's list reads a failure as empty. The
 * request is returned as it is, so Sulu can still abort it.
 */
export function watchLoad(request, rows) {
  failures.delete(rows);
  latest.set(rows, request);
  request.then(() => {}, (error) => {
    if (latest.get(rows) === request && error?.name !== 'AbortError') {
      failures.set(rows, failureOf(error));
    }
  });

  return request;
}

/** `'session'`, `'load'`, or null when the rows loaded. */
export function loadFailure(rows) {
  return failures.get(rows) ?? null;
}

/** Sulu's loading strategy, watching each load. */
export function watchingStrategy(Base) {
  return class extends Base {
    load(resourceKey, options, parentId) {
      return watchLoad(super.load(resourceKey, options, parentId), this.structureStrategy.data);
    }
  };
}
