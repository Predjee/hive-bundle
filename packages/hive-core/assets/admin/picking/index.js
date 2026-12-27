import { viewRegistry } from 'sulu-admin-bundle/containers';
import PickingView from './PickingView';
import PickRoundView from './PickRoundView';

export function registerPicking() {
  viewRegistry.add('yiggle_hive.picking_list', PickingView);
  viewRegistry.add('yiggle_hive.picking_round', PickRoundView);
}
