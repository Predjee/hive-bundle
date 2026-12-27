// No React or Sulu, so node tests cover it.

/** The ids a new round starts with: the oldest ones, as many as fit in one. */
export const firstRound = (waiting, perRound) => waiting.slice(0, perRound).map((order) => order.id);

/** How far a round is, from 0 to 100. */
export const percentOf = ({ picked, units }) => (units > 0 ? Math.round((picked / units) * 100) : 100);

export const unitsOf = (products) => products.reduce((sum, product) => ({ units: sum.units + product.units, picked: sum.picked + product.picked }), { units: 0, picked: 0 });

const plain = (code) => String(code ?? '').trim().toLowerCase();

/** What a scanner read, or what somebody typed: a barcode or an article number. A scanner may leave out or add the zero a UPC starts with. */
export function productOf(products, code) {
  const read = plain(code);
  const isCode = (value) => plain(value) !== '' && (plain(value) === read || plain(value).replace(/^0+/, '') === read.replace(/^0+/, ''));

  return read === '' ? null : products.find((product) => plain(product.number) === read || isCode(product.barcode)) ?? null;
}

/** Where the next unit goes: boxes fill in their order. */
export const nextBox = (product) => product.boxes.find((box) => box.picked < box.units) ?? null;

export const toDo = (products) => products.filter((product) => !product.settled);

export const done = (products) => products.filter((product) => product.settled);

/** What to get now: what somebody chose or scanned last, else the next one past the shelves. */
export const currentOf = (waiting, chosen) => waiting.find((product) => product.key === chosen) ?? waiting[0] ?? null;

/** A number somebody typed, never more than there should be. */
export const counted = (value, most) => Math.max(0, Math.min(most, Math.round(Number(value)) || 0));

/** One unit more of what was scanned: what to tell the server, or why not. */
export function scanned(products, code) {
  const product = productOf(products, code);
  if (product === null) {
    return { product: null, refusal: 'unknown' };
  }
  const box = nextBox(product);

  return box === null ? { product, refusal: 'enough' } : { product, refusal: null, box: box.box, units: product.picked + 1 };
}

/** What a box is waiting for. */
export function stateOf(order) {
  if (order.ended) {
    return 'ended';
  }
  if (!order.picked) {
    return 'picking';
  }

  if (order.complete) {
    return 'ready';
  }

  return order.goods.some((goods) => goods.picked > 0) ? 'short' : 'empty';
}
