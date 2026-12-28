import { viewRegistry } from 'sulu-admin-bundle/containers';
import { registerActionDialog } from '../submission/sections/actionDialogs';
import OrderAddressDialog from './orders/OrderAddressDialog';
import OrderDeliveryDialog from './orders/OrderDeliveryDialog';
import OrdersView from './orders/OrdersView';

export function registerShop() {
  viewRegistry.add('yiggle_hive.orders_workspace', OrdersView);
  registerActionDialog('order_delivery', OrderDeliveryDialog);
  registerActionDialog('order_address', OrderAddressDialog);
}
