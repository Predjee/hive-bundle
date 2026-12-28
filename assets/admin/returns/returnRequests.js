// No React or Sulu, so node tests cover it.

const units = (value, most) => {
  const number = Number.parseInt(value, 10);

  return Number.isNaN(number) ? 0 : Math.max(0, Math.min(most, number));
};

/** Units by line: what was typed, or `start` of a line nobody touched. */
export const chosenUnits = (goods, chosen, start) => Object.fromEntries(goods.map((line) => [line.id, units(chosen[line.id] ?? start(line), line.units)]));

/** One product with one unit is what they mean; otherwise the editor says what. */
export const registerRequest = (goods, chosen, { reason, tell }) => ({
  units: chosenUnits(goods, chosen, () => (goods.length === 1 ? goods[0].units : 0)),
  reason,
  tellCustomer: tell,
});

/** Everything arrived and can be sold again unless it came back broken, until the editor says otherwise; never more for sale than arrived. */
export function receiveRequest(goods, arrived, sellable, tell, isBroken = false) {
  const received = chosenUnits(goods, arrived, (line) => line.units);

  return {
    received,
    sellable: chosenUnits(goods.map((line) => ({ ...line, units: received[line.id] })), sellable, (line) => (isBroken ? 0 : line.units)),
    tellCustomer: tell,
  };
}

export const planUrl = (endpoint, chosen) => (chosen === null ? endpoint : `${endpoint}?with=${chosen.join(',')}`);

export const toggled = (chosen, position) => (chosen.includes(position) ? chosen.filter((one) => one !== position) : [...chosen, position]);
