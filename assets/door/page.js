// What the page of the door says: its texts, its language and where it asks.

import { filled } from './texts.js';

const data = JSON.parse(document.getElementById('door-data').textContent);

export const { page, api, worker } = data;

const language = document.documentElement.lang;

/** With the region of the phone, so times are 14:00 or 2:00 PM as its owner is used to. */
export const locale = navigator.languages?.find((one) => one.split('-')[0] === language) ?? language;

export const t = (key, parameters) => filled(data.texts[key] ?? key, parameters, locale);

const DOOR = /\/([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})\/?$/i;

/** Which door this is; null at the address without one. */
export const doorId = () => DOOR.exec(window.location.pathname)?.[1].toLowerCase() ?? null;
