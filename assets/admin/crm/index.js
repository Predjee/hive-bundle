import { viewRegistry } from 'sulu-admin-bundle/containers';
import { formToolbarActionRegistry } from 'sulu-admin-bundle/views';
import { registerActionDialog } from '../submission/sections/actionDialogs';
import ChooseContactDialog from './ChooseContactDialog';
import ContactActivityView from './ContactActivityView';
import DownloadContactGroupToolbarAction from './DownloadContactGroupToolbarAction';

export function registerCrm() {
  viewRegistry.add('yiggle_hive.contact_activity', ContactActivityView);
  formToolbarActionRegistry.add('yiggle_hive.download_contact_group', DownloadContactGroupToolbarAction);
  registerActionDialog('choose_contact', ChooseContactDialog);
}
