import { viewRegistry } from 'sulu-admin-bundle/containers';
import DoorView from './DoorView';
import EventView from './event/EventView';
import TicketEventsView from './TicketEventsView';

export function registerTickets() {
  viewRegistry.add('yiggle_hive.ticket_events', TicketEventsView);
  viewRegistry.add('yiggle_hive.ticket_event', EventView);
  viewRegistry.add('yiggle_hive.ticket_door', DoorView);
}
