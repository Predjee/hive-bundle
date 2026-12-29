import { viewRegistry } from 'sulu-admin-bundle/containers';
import DoorsView from './doors/DoorsView';
import EventView from './event/EventView';
import NewsView from './news/NewsView';
import PlanningView from './planning/PlanningView';
import SalesView from './sales/SalesView';
import TicketEventsView from './TicketEventsView';

export function registerTickets() {
  viewRegistry.add('yiggle_hive.ticket_events', TicketEventsView);
  viewRegistry.add('yiggle_hive.ticket_event', EventView);
  viewRegistry.add('yiggle_hive.ticket_planning', PlanningView);
  viewRegistry.add('yiggle_hive.ticket_sales', SalesView);
  viewRegistry.add('yiggle_hive.ticket_news', NewsView);
  viewRegistry.add('yiggle_hive.ticket_door', DoorsView);
}
