import { viewRegistry } from 'sulu-admin-bundle/containers';
import InvoiceLayoutEditor from './layout/InvoiceLayoutEditor';
import InvoicesView from './invoices/InvoicesView';

export function registerInvoicing() {
  viewRegistry.add('yiggle_hive.invoice_layout_editor', InvoiceLayoutEditor);
  viewRegistry.add('yiggle_hive.invoices_workspace', InvoicesView);
}
