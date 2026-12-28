import { parseFilenameFromContentDisposition } from '../../shared/download';
import { getJson, readJson, RequestError, sendForJson, sendJson } from '../../shared/request';
import { listJson } from '../../shared/workspace/listResponse';

const SUBMISSIONS = '/admin/api/hive/submissions';
const submission = (id, suffix = '') => `${SUBMISSIONS}/${encodeURIComponent(id)}${suffix}`;

export const loadList = (formId, query) =>
  sendJson('GET', `/admin/api/hive/forms/${encodeURIComponent(formId)}/submissions?${query}`).then(listJson);

/** The server's message for an error when it sends one. */
export const loadFilterQuestions = (formId) => getJson(`/admin/api/hive/forms/${encodeURIComponent(formId)}/inbox-filters`);

export const resendConfirmation = (id) => sendForJson('POST', submission(id, '/resend-confirmation'));

const answersEndpoint = (id) => submission(id, '/answers');

export const loadTypedAnswers = (id) => getJson(answersEndpoint(id));

export const correctAnswers = (id, answers, resend) => sendForJson('POST', answersEndpoint(id), { answers, resend });

export const updateSubmission = (id, body) => sendForJson('PUT', submission(id), body);

export const loadSubmission = (id) => getJson(submission(id));

/** Callers pass only endpoints that passed `isAllowedEndpoint`. */
export const postAction = (endpoint) => sendForJson('POST', endpoint);

export const removeSubmission = (id) =>
  sendJson('DELETE', submission(id)).then((response) => {
    // An answer that says why it stays is an error with that text.
    return response.ok ? undefined : readJson(response);
  });

/** The server's message is the error text when it sends one. */
export function downloadExport(formId, format, query) {
  const url = `/admin/api/hive/forms/${encodeURIComponent(formId)}/submissions.${format}${query ? `?${query}` : ''}`;

  return fetch(url, {
    credentials: 'same-origin',
    headers: {
      Accept: format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv',
      'X-Requested-With': 'XMLHttpRequest',
    },
  }).then((response) => {
    if (!response.ok) {
      return (response.headers.get('content-type') || '').includes('application/json')
        ? readJson(response)
        : response.text().then((text) => {
          throw new Error(text);
        });
    }
    const filename = parseFilenameFromContentDisposition(response.headers.get('Content-Disposition'), `submissions_${formId}_submissions.${format}`);

    return response.blob().then((blob) => ({ blob, filename }));
  });
}

const batch = (what, body) => sendForJson('POST', `/admin/api/hive/submission-batches/${what}`, body);

export const markHandled = (ids, handled) => batch('handled', { ids, handled });

export const removeSubmissions = (ids) => batch('removed', { ids });

const cancelEndpoint = (id) => submission(id, '/cancel');

export const loadCancelOptions = (id) => getJson(cancelEndpoint(id));

/** The server decides everything else. */
export const postCancel = (id, releasePlaces) => sendForJson('POST', cancelEndpoint(id), { releasePlaces });
