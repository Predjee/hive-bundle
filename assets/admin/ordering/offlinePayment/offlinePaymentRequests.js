// `endpoint` is an action endpoint the pane allowed (isAllowedEndpoint).
import { getJson, sendForJson } from '../../shared/request';

export const loadOfflinePaymentOptions = (endpoint) => getJson(endpoint);

// `endpoint` may carry the action's own suffix, such as `/difference`.
export const postOfflinePaymentEntry = (endpoint, payload) => sendForJson('POST', endpoint, payload);
