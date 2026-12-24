import { fieldRegistry, listFieldTransformerRegistry, viewRegistry } from 'sulu-admin-bundle/containers';
import { formToolbarActionRegistry } from 'sulu-admin-bundle/views';
import BulkEditView from './bulk/BulkEditView';
import CompletenessFieldTransformer from './list/CompletenessFieldTransformer';
import ThumbnailFieldTransformer from './list/ThumbnailFieldTransformer';
import ImportView from './transfer/ImportView';
import CategoriesView from './categories/CategoriesView';
import CategoryPickerField from './fields/CategoryPickerField';
import ChoiceField from './fields/ChoiceField';
import ProductTypeField from './fields/ProductTypeField';
import CategoryAddBelowToolbarAction from './categories/CategoryAddBelowToolbarAction';
import CategoryMoveToolbarAction from './categories/CategoryMoveToolbarAction';
import ProductsView from './products/ProductsView';
import SetupView from './setup/SetupView';
import CopyLanguageToolbarAction from './product/CopyLanguageToolbarAction';
import CopyProductToolbarAction from './product/CopyProductToolbarAction';
import VariantMaker from './variants/VariantMaker';
import SearchSnippetField from './search/SearchSnippetField';

export function registerCatalog() {
  fieldRegistry.add('hive_category_picker', CategoryPickerField);
  fieldRegistry.add('hive_catalog_choice', ChoiceField);
  fieldRegistry.add('hive_product_type_choice', ProductTypeField);
  fieldRegistry.add('hive_variant_maker', VariantMaker);
  fieldRegistry.add('hive_search_snippet', SearchSnippetField);
  listFieldTransformerRegistry.add('hive_completeness', new CompletenessFieldTransformer());
  listFieldTransformerRegistry.add('hive_thumbnail', new ThumbnailFieldTransformer());
  viewRegistry.add('yiggle_hive.catalog_bulk_edit', BulkEditView);
  viewRegistry.add('yiggle_hive.catalog_import', ImportView);
  viewRegistry.add('yiggle_hive.catalog_products', ProductsView);
  viewRegistry.add('yiggle_hive.catalog_categories', CategoriesView);
  viewRegistry.add('yiggle_hive.catalog_setup_list', SetupView);
  formToolbarActionRegistry.add('yiggle_hive.catalog_copy', CopyProductToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.catalog_category_move', CategoryMoveToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.catalog_category_add_below', CategoryAddBelowToolbarAction);
  formToolbarActionRegistry.add('yiggle_hive.catalog_copy_language', CopyLanguageToolbarAction);
}
