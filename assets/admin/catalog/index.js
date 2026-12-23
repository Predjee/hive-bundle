import { viewRegistry } from 'sulu-admin-bundle/containers';
import VariantsView from './variants/VariantsView';

export function registerCatalog() {
  viewRegistry.add('yiggle_hive.catalog_variants', VariantsView);
}
