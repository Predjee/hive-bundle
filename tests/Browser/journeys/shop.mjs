import { expect } from '@playwright/test';

const HIVE = '/admin/api/hive';

/** What a visitor reads, in the languages the journeys go through. */
export const WORDS = {
  en: {
    addToCart: 'Add to cart', checkout: 'Checkout', firstName: 'First name', lastName: 'Last name', email: /email address/i, street: /street/i, postalCode: /postal code/i, city: 'City',
    next: 'Next', agree: /agree/i, orderAndPay: 'Order and pay', received: /received your order/i, confirmation: /order|submission/i, onItsWay: /on its way/i, logIn: /log in|sign in/i, orders: 'Orders', track: /follow/i, delivered: /to the door/i,
  },
  nl: {
    addToCart: 'In winkelwagen', checkout: 'Afrekenen', firstName: 'Voornaam', lastName: 'Achternaam', email: /e-mailadres/i, street: /straat/i, postalCode: /postcode/i, city: /plaats|stad/i,
    next: 'Volgende', agree: /akkoord/i, orderAndPay: 'Bestellen en betalen', received: /bestelling ontvangen/i, confirmation: /bestelling|inzending|aanmelding/i, onItsWay: /onderweg/i, logIn: /inlog/i, orders: 'Bestellingen', track: /volg/i, delivered: /to the door/i,
  },
};

async function send(request, method, path, data = undefined) {
  const response = await request.fetch(HIVE + path, { method, data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  expect(response.ok(), `${method} ${path}: ${response.status()} ${(await response.text()).slice(0, 600)}`).toBeTruthy();

  return response.status() === 204 ? null : response.json();
}

const rowsOf = (answer) => Object.values(answer._embedded)[0];

/** An online checkout in the language, made when the site has none. */
async function checkoutIn(request, locale) {
  const forms = rowsOf(await send(request, 'GET', `/forms?kind=checkout&locale=${locale}&limit=50`));
  for (const { id } of forms) {
    const form = await send(request, 'GET', `/forms/${id}`);
    if (form.status === 'online' && form.locale === locale) {
      return;
    }
  }
  const { id } = await send(request, 'POST', `/forms?kind=checkout&locale=${locale}`, { title: `Checkout ${locale}`, locale });
  const form = await send(request, 'GET', `/forms/${id}`);
  await send(request, 'PUT', `/forms/${id}`, { ...form, locale, status: 'online', paymentMode: 'online', paymentProvider: 'fake', sentMailEnabled: true });
}

/** Everything a shop needs before its first order: who sells, a product on a shelf, ways to deliver and a checkout per language. */
export async function openShop(request, name) {
  const settings = await send(request, 'GET', '/shop-settings/shop?locale=en');
  await send(request, 'PUT', '/shop-settings/shop?locale=en', { ...settings, companyName: settings.companyName || 'Journeys', address: settings.address || 'Quayside 14', postalCode: settings.postalCode || '1019 AB', city: settings.city || 'Amsterdam', country: settings.country || 'NL' });
  const type = await send(request, 'POST', '/catalog/product-types?locale=en', { label: `Goods ${name}`, attributes: [], axes: [] });
  const sku = `J-${name.toUpperCase()}`;
  const { id } = await send(request, 'POST', '/catalog/products?locale=en', { productType: type.id, sku, value_name: `Mug ${name}`, categories: [] });
  for (const locale of ['en', 'nl']) {
    const product = await send(request, 'GET', `/catalog/products/${id}?locale=${locale}`);
    await send(request, 'PUT', `/catalog/products/${id}?locale=${locale}`, { ...product, enabled: true, value_name: locale === 'en' ? `Mug ${name}` : `Beker ${name}`, shopPrice: '14.00', stock: 50, shelfPlace: `Z-${name}`, seoSlug: `mug-${name}` });
    await checkoutIn(request, locale);
  }
  const service = 'Practice carrier';
  const deliver = async (title, shipping) => {
    const method = await send(request, 'POST', '/shop/delivery-methods?locale=en', { name: `${title} ${name}`, way: shipping ? 'send' : 'pick_up', active: true, position: 0, shipping: shipping ?? 'by_hand', rates: shipping ? [{ type: 'rate', countries: [], price: '4.95' }] : [] });
    expect(method.shipping, 'The host needs yiggle_hive.shop.practice_carrier.').toBe(shipping ?? 'by_hand');

    return { id: method.id, name: `${title} ${name}` };
  };

  return {
    id,
    sku,
    slug: `mug-${name}`,
    price: 14,
    toTheDoor: await deliver('To the door', `${service}/home`),
    toAPoint: await deliver('Near you', `${service}/pickup_point`),
    collect: await deliver('Collect', null),
    async close() {
      for (const method of [this.toTheDoor, this.toAPoint, this.collect]) {
        await send(request, 'DELETE', `/shop/delivery-methods/${method.id}`);
      }
      await send(request, 'DELETE', `/catalog/products/${id}`);
    },
  };
}

/** The form to withdraw with, made when the site has none. */
export async function withdrawalForm(request, locale) {
  const [known] = rowsOf(await send(request, 'GET', `/forms?kind=withdrawal&locale=${locale}&limit=50`));
  if (!known) {
    const { id } = await send(request, 'POST', `/forms?kind=withdrawal&locale=${locale}`, { title: 'Withdrawal', locale });
    await send(request, 'PUT', `/forms/${id}`, { ...(await send(request, 'GET', `/forms/${id}`)), locale, status: 'online' });
  }
}

/** The order of somebody in the admin. */
export async function orderOf(request, email) {
  const [order] = rowsOf(await send(request, 'GET', `/shop/orders?search=${encodeURIComponent(email)}&chip=all`));

  return order;
}

export { send };
