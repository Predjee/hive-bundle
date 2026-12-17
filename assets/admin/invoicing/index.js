import { viewRegistry } from 'sulu-admin-bundle/containers';
import InvoiceLayoutEditor from './layout/InvoiceLayoutEditor';

export function registerInvoicing() {
  viewRegistry.add('yiggle_hive.invoice_layout_editor', InvoiceLayoutEditor);
}
