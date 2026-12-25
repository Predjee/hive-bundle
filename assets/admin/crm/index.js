import { viewRegistry } from 'sulu-admin-bundle/containers';
import { registerActionDialog } from '../submission/sections/actionDialogs';
import ChooseContactDialog from './ChooseContactDialog';
import ContactActivityView from './ContactActivityView';

export function registerCrm() {
  viewRegistry.add('yiggle_hive.contact_activity', ContactActivityView);
  registerActionDialog('choose_contact', ChooseContactDialog);
}
