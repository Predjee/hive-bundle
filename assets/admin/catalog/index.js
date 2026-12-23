import { listFieldTransformerRegistry, viewRegistry } from 'sulu-admin-bundle/containers';
import { formToolbarActionRegistry, listToolbarActionRegistry } from 'sulu-admin-bundle/views';
import BulkEditToolbarAction from './bulk/BulkEditToolbarAction';
import BulkEditView from './bulk/BulkEditView';
import CompletenessFieldTransformer from './list/CompletenessFieldTransformer';
import ThumbnailFieldTransformer from './list/ThumbnailFieldTransformer';
import ExportToolbarAction from './transfer/ExportToolbarAction';
import ImportToolbarAction from './transfer/ImportToolbarAction';
import ImportView from './transfer/ImportView';
import CopyLanguageToolbarAction from './product/CopyLanguageToolbarAction';
import CopyProductToolbarAction from './product/CopyProductToolbarAction';
import VariantsView from './variants/VariantsView';

export function registerCatalog() {
  viewRegistry.add('yiggle_hive.catalog_variants', VariantsView);
  listFieldTransformerRegistry.add('hive_completeness', new CompletenessFieldTransformer());
  listFieldTransformerRegistry.add('hive_thumbnail', new ThumbnailFieldTransformer());
  viewRegistry.add('yiggle_hive.catalog_bulk_edit', BulkEditView);
  listToolbarActionRegistry.add('yiggle_hive.catalog_bulk_edit', BulkEditToolbarAction);
  viewRegistry.add('yiggle_hive.catalog_import', ImportView);
  listToolbarActionRegistry.add('yiggle_hive.catalog_export', ExportToolbarAction);
  listToolbarActionRegistry.add('yiggle_hive.catalog_import', ImportToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.catalog_copy', CopyProductToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.catalog_copy_language', CopyLanguageToolbarAction);
}
