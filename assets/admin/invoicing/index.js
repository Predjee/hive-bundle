import { viewRegistry } from 'sulu-admin-bundle/containers';
import { registerActionDialog } from '../submission/sections/actionDialogs';
import InvoiceCorrectionDialog from './InvoiceCorrectionDialog';
import InvoiceLayoutEditor from './layout/InvoiceLayoutEditor';
import InvoicesView from './invoices/InvoicesView';

export function registerInvoicing() {
  viewRegistry.add('yiggle_hive.invoice_layout_editor', InvoiceLayoutEditor);
  viewRegistry.add('yiggle_hive.invoices_workspace', InvoicesView);
  registerActionDialog('invoice_correction', InvoiceCorrectionDialog);
}
