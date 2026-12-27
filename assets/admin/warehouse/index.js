import { viewRegistry } from 'sulu-admin-bundle/containers';
import WarehouseView from './WarehouseView';

export function registerWarehouse() {
  viewRegistry.add('yiggle_hive.warehouse', WarehouseView);
}
