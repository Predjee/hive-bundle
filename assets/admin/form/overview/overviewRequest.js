export function loadOverview(formId) {
  return fetch(`/admin/api/hive/forms/${encodeURIComponent(formId)}/overview`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
  }).then((response) => {
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    return response.json();
  });
}
