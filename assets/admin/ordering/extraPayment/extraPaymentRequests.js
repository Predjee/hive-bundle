// `endpoint` is an action endpoint the pane allowed (isAllowedEndpoint).
import { getJson, sendForJson } from '../../shared/request';

export const loadExtraPayment = (endpoint) => getJson(endpoint);

/** The server sends back the payment's own amount. */
export const postSendBack = (endpoint, idempotencyKey) => sendForJson('POST', endpoint, { idempotencyKey });
