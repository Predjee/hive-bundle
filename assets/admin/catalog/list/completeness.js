// Free of React so they can be tested on their own.

/** "8/10" from the list as numbers, or null when the value is not a score. */
export function parseScore(value) {
  const match = /^(\d+)\/(\d+)$/.exec(String(value ?? ''));

  return match ? { filled: Number(match[1]), required: Number(match[2]) } : null;
}

/** Complete is good news; anything missing waits for the editor. */
export const scoreTone = (score) => (score.filled >= score.required ? 'success' : 'warning');
