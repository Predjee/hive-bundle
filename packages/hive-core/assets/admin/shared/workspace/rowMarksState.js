// No React or Sulu, so node tests cover it.

/** What the server takes in one request. */
export const PART = 100;

export const toggled = (ids, id) => (ids.includes(id) ? ids.filter((one) => one !== id) : [...ids, id]);

/** `{ done, refused, message }` of all parts together. */
export async function inParts(ids, send, size = PART) {
  const total = { done: 0, refused: 0, message: '' };
  for (let start = 0; start < ids.length; start += size) {
    // One after the other: a part that fails keeps what the parts before it did.
    const part = await send(ids.slice(start, start + size));
    total.done += part?.done ?? 0;
    total.refused += part?.refused ?? 0;
    total.message = part?.message ?? '';
  }

  return total;
}
