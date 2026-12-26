// The steps of a formula as the server read them (Formula, Arithmetic and AnswerNumbers in PHP). Free of the DOM, so a list of examples
// tests both.

const DAY_MS = 86_400_000;

const FUNCTIONS = {
  '+': ([a, b]) => a + b,
  '-': ([a, b]) => a - b,
  '*': ([a, b]) => a * b,
  '/': ([a, b]) => (b === 0 ? null : a / b),
  neg: ([a]) => -a,
  round: ([a]) => rounded(a, 0),
  up: ([a]) => Math.ceil(rounded(a, 9)),
  down: ([a]) => Math.floor(rounded(a, 9)),
  min: (values) => Math.min(...values),
  max: (values) => Math.max(...values),
};

/** Half goes away from zero, as in PHP. */
export function rounded(value, decimals) {
  const shifted = Number(`${Math.abs(value).toPrecision(15)}e${decimals}`);
  const whole = Number.isNaN(shifted) ? Math.abs(value) * 10 ** decimals : shifted;

  return Math.sign(value) * (Math.round(whole) / 10 ** decimals) + 0;
}

/** Null when there is no answer, such as a division by zero. */
export function resultOf(steps, numberOf) {
  const stack = [];
  steps.forEach((step) => {
    if (typeof step === 'number') {
      stack.push(step);
    } else if (step.name !== undefined) {
      stack.push(numberOf(step.name));
    } else {
      const values = stack.splice(-step.take);
      stack.push(values.includes(null) ? null : FUNCTIONS[step.do]?.(values) ?? null);
    }
  });
  const [result = null] = stack;

  return Number.isFinite(result) ? result : null;
}

/** The number an answer as text stands for: a date counts its days, anything else than a number is 0. */
export function numberFrom(text) {
  const value = String(text ?? '').replace(/\s/g, '');
  const date = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  if (date) {
    return Date.UTC(Number(date[1]), Number(date[2]) - 1, Number(date[3])) / DAY_MS;
  }
  const number = value === '' ? 0 : Number(value.includes('.') ? value : value.replace(',', '.'));

  return Number.isFinite(number) ? number : 0;
}

/** `hive_flow[step][rooms][0][width]` as its parts after the form's name. */
export const pathOf = (name) => Array.from(String(name ?? '').matchAll(/\[([^\]]*)\]/g), (match) => match[1]);
