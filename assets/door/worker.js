// `APP` stands above this: the version of the app and its files. The phone keeps those and the page around them, so the door opens
// without a connection. What the door asks and tells never comes from here.

const CACHE = `hive-door-${APP.version}`;
const PAGE = new URL(self.registration.scope);
const PATIENCE = 4000;

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll([...APP.files, new Request(PAGE, { cache: 'reload' })])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(caches.keys().then((names) => Promise.all(names.filter((name) => name.startsWith('hive-door-') && name !== CACHE).map((name) => caches.delete(name)))).then(() => self.clients.claim()));
});

const isPage = ({ mode, url }) => mode === 'navigate' && (new URL(url).pathname === PAGE.pathname || new URL(url).pathname.startsWith(`${PAGE.pathname}/`));

/** The newest page when there is a connection that answers in time. */
async function pageOf(request) {
  const known = await caches.match(PAGE, { cacheName: CACHE });
  const asked = fetch(request);
  if (known === undefined) {
    return asked;
  }
  const late = new Promise((done) => {
    setTimeout(() => done(known), PATIENCE);
  });

  return Promise.race([asked.then((response) => (response.ok ? response : known), () => known), late]);
}

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') {
    return;
  }
  if (isPage(request)) {
    event.respondWith(pageOf(request));
  } else if (new URL(request.url).pathname.includes('/_hive/door-app/')) {
    event.respondWith(caches.match(request).then((known) => known ?? fetch(request)));
  }
});
