import { viewRegistry } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { formToolbarActionRegistry } from 'sulu-admin-bundle/views';
import { describeRecords } from '../shared/records/recordRows';
import { registerActionDialog } from '../submission/sections/actionDialogs';
import ChooseContactDialog from './ChooseContactDialog';
import ContactActivityView from './ContactActivityView';
import DownloadContactGroupToolbarAction from './DownloadContactGroupToolbarAction';

export function registerCrm() {
  viewRegistry.add('yiggle_hive.contact_activity', ContactActivityView);
  formToolbarActionRegistry.add('yiggle_hive.download_contact_group', DownloadContactGroupToolbarAction);
  describeRecords('hive_contact_groups', (row) => ({ sub: translate('yiggle_hive.crm.group.people.count', { count: row.people }) }));
  registerActionDialog('choose_contact', ChooseContactDialog);
}
