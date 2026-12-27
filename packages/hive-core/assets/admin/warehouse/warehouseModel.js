// No React or Sulu, so node tests cover it.

/** A number somebody typed; null while it is not one yet. */
export function unitsFrom(value, least = 1) {
  const text = String(value ?? '').trim();

  return /^\d+$/.test(text) && Number(text) >= least ? Number(text) : null;
}

/** What each thing people do with goods needs before it can be done. */
const NEEDS = { 'put-in': ['place'], move: ['from', 'to'], count: ['place'] };

const LEAST = { count: 0 };

/** What to send, or null while something is missing. */
export function bodyOf(action, item, { units, isNew, ...codes }) {
  const amount = unitsFrom(units, LEAST[action] ?? 1);
  const places = NEEDS[action].map((name) => [name, String(codes[name] ?? '').trim()]);
  if (amount === null || places.some(([, code]) => code === '')) {
    return null;
  }

  return { item, units: amount, ...Object.fromEntries(places), ...(action === 'put-in' ? { new: isNew } : {}) };
}

/** What a dialog starts with. Goods that were counted already and lie nowhere yet are most likely what is put away now. */
export function startOf(action, product, place = null) {
  if (action === 'put-in') {
    const waiting = product.withoutPlace ?? 0;

    return { place: product.places[0]?.code ?? '', units: waiting > 0 ? String(waiting) : '', isNew: waiting <= 0 };
  }

  return action === 'move' ? { from: place.code, to: '', units: String(place.units) } : { place: place.code, units: String(place.units) };
}

/** `[key, number]` of what is worth saying about the stock of a product. */
export function factsOf(product) {
  const facts = [['on_shelves', product.onShelves]];
  if (product.forSale !== null) {
    facts.push(['for_sale', product.forSale]);
  }
  if (product.toSend > 0) {
    facts.push(['to_send', product.toSend]);
  }

  return facts;
}

/** The difference between the shelves and the stock: `[key, units]`, or null when they agree or nobody counts. */
export function differenceOf({ withoutPlace }) {
  if (withoutPlace === null || withoutPlace === 0) {
    return null;
  }

  return withoutPlace > 0 ? ['without_place', withoutPlace] : ['too_many', -withoutPlace];
}

/** The next page under what is there already, without a place twice when one was added in between. */
export function withPage(before, next) {
  const known = new Set(before.map((place) => place.id));

  return [...before, ...next.filter((place) => !known.has(place.id))];
}
