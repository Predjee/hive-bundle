// So each screen names a state the same way.

const TONES = {
  payment: {
    open: 'neutral',
    pending: 'warning',
    completed: 'success',
    cancelled: 'neutral',
    failed: 'danger',
    expired: 'neutral',
    refunded: 'neutral',
    charged_back: 'danger',
  },
  order: {
    placed: 'neutral',
    paid: 'success',
    cancelled: 'neutral',
    partially_refunded: 'warning',
    refunded: 'neutral',
    charged_back: 'danger',
  },
  delivery: {
    send_open: 'warning',
    send_partly: 'warning',
    send_sent: 'success',
    pick_up_open: 'warning',
    pick_up_ready: 'neutral',
    pick_up_picked_up: 'success',
    withdrawn: 'danger',
    not_passed_on: 'danger',
  },
  invoice: {
    issued: 'success',
    credited: 'neutral',
    partly_credited: 'neutral',
    open: 'warning',
    overdue: 'danger',
    paid: 'success',
  },
  discount: {
    usable: 'success',
    scheduled: 'neutral',
    ended: 'neutral',
    off: 'warning',
  },
  refund: {
    pending: 'warning',
    completed: 'success',
    failed: 'danger',
  },
};

export const UNKNOWN_LABEL = 'yiggle_hive.status.unknown';

export const statusKinds = () => Object.fromEntries(Object.entries(TONES).map(([kind, states]) => [kind, Object.keys(states)]));

/** A state the admin does not know yet reads "Unknown" instead of a machine name. */
export function badgeOf(kind, status) {
  const tone = Object.hasOwn(TONES, kind) && Object.hasOwn(TONES[kind], status) ? TONES[kind][status] : null;
  if (tone === null) {
    return { tone: 'neutral', labelKey: UNKNOWN_LABEL };
  }

  return { tone, labelKey: `yiggle_hive.status.${kind}.${status}` };
}
