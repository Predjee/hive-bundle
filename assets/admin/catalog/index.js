import { viewRegistry } from 'sulu-admin-bundle/containers';
import { listToolbarActionRegistry } from 'sulu-admin-bundle/views';
import BulkEditToolbarAction from './bulk/BulkEditToolbarAction';
import BulkEditView from './bulk/BulkEditView';
import VariantsView from './variants/VariantsView';

export function registerCatalog() {
  viewRegistry.add('yiggle_hive.catalog_variants', VariantsView);
  viewRegistry.add('yiggle_hive.catalog_bulk_edit', BulkEditView);
  listToolbarActionRegistry.add('yiggle_hive.catalog_bulk_edit', BulkEditToolbarAction);
}
