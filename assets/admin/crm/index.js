import { viewRegistry } from 'sulu-admin-bundle/containers';
import ContactActivityView from './ContactActivityView';

export function registerCrm() {
  viewRegistry.add('yiggle_hive.contact_activity', ContactActivityView);
}
