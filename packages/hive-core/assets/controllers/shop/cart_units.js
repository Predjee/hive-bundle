/**
 * The number of units in the visitor's cart, from the cookie the server sets beside it; 0 without a readable one.
 *
 * @param {string} cookies as `document.cookie` gives them
 * @param {string} name
 * @returns {number}
 */
export function unitsIn(cookies, name) {
  const entry = cookies.split('; ').find((cookie) => cookie.startsWith(`${name}=`));
  const value = entry?.slice(name.length + 1) ?? '';

  return /^\d{1,9}$/.test(value) ? Number(value) : 0;
}
