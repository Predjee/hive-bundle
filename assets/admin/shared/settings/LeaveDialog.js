import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { Dialog } from '../ui';

/** Asks before leaving unsaved changes; `guard` is a LeaveGuard. */
function LeaveDialog({ guard }) {
  return React.createElement(Dialog, {
    cancelText: translate('sulu_admin.cancel'),
    confirmText: translate('sulu_admin.confirm'),
    onCancel: guard.cancel,
    onConfirm: guard.confirm,
    open: guard.open,
    title: translate('sulu_admin.dirty_warning_dialog_title'),
  }, translate('sulu_admin.dirty_warning_dialog_text'));
}

export default observer(LeaveDialog);
