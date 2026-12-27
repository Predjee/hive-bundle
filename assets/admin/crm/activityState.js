// No React or Sulu, so node tests cover it.

/** What happened to the money, when there is any; else only that it was cancelled. A form that was just sent needs no badge. */
export function activityBadge(row) {
  if (row?.status === 'cancelled') {
    return { kind: 'order', status: 'cancelled' };
  }

  return row?.orderState ? { kind: 'order', status: row.orderState } : null;
}

export const activityEndpoint = (contactId) => `/admin/api/hive/contacts/${encodeURIComponent(contactId)}/activity`;
