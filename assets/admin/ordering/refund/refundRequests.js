// `endpoint` is an action endpoint the pane allowed (isAllowedEndpoint).
import { getJson, sendForJson } from '../../shared/request';

export const loadRefundOptions = (endpoint) => getJson(endpoint);

export const loadRefundPreview = (endpoint, query) => getJson(`${endpoint}/preview${query ? `?${query}` : ''}`);

/** The server works out the amount. */
export const postRefund = (endpoint, quantities, idempotencyKey, releasePlaces = false) =>
  sendForJson('POST', endpoint, { quantities, idempotencyKey, releasePlaces });
