import { viewRegistry } from 'sulu-admin-bundle/containers';
import InvoiceLayoutEditor from './layout/InvoiceLayoutEditor';
import InvoiceView from './view/InvoiceView';

export function registerInvoicing() {
  viewRegistry.add('yiggle_hive.invoice_layout_editor', InvoiceLayoutEditor);
  viewRegistry.add('yiggle_hive.invoice_view', InvoiceView);
}
