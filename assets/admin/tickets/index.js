import { viewRegistry } from 'sulu-admin-bundle/containers';
import DoorView from './DoorView';
import TicketFormsView from './TicketFormsView';

export function registerTickets() {
  viewRegistry.add('yiggle_hive.ticket_forms', TicketFormsView);
  viewRegistry.add('yiggle_hive.ticket_door', DoorView);
}
