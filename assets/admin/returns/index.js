import { registerActionDialog } from '../submission/sections/actionDialogs';
import ReceiveReturnDialog from './ReceiveReturnDialog';
import RefundReturnDialog from './RefundReturnDialog';
import RegisterReturnDialog from './RegisterReturnDialog';

export function registerReturns() {
  registerActionDialog('return_register', RegisterReturnDialog);
  registerActionDialog('return_receive', ReceiveReturnDialog);
  registerActionDialog('return_refund', RefundReturnDialog);
}
