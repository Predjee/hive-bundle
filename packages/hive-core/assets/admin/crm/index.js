import { viewRegistry } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import { formToolbarActionRegistry } from 'sulu-admin-bundle/views';
import { describeRecords } from '../shared/records/recordRows';
import { interfaceDate } from '../shared/interfaceLocale';
import { registerActionDialog } from '../submission/sections/actionDialogs';
import ChooseContactDialog from './ChooseContactDialog';
import ContactActivityView from './ContactActivityView';
import DownloadContactGroupToolbarAction from './DownloadContactGroupToolbarAction';
import ImportContactsView from './import/ImportContactsView';
import { toneOf, WHEN_TEXTS } from './noteState';

export function registerCrm() {
  viewRegistry.add('yiggle_hive.contact_activity', ContactActivityView);
  viewRegistry.add('yiggle_hive.contact_import', ImportContactsView);
  formToolbarActionRegistry.add('yiggle_hive.download_contact_group', DownloadContactGroupToolbarAction);
  describeRecords('hive_contact_groups', (row) => ({ sub: translate('yiggle_hive.crm.group.people.count', { count: row.people }) }));
  describeRecords('hive_contact_follow_ups', (row) => ({ sub: [row.person, row.assignee ? translate('yiggle_hive.crm.note.for', { name: row.assignee }) : null].filter(Boolean).join(' · '), badges: [{ tone: toneOf(row) ?? 'neutral', text: translate(WHEN_TEXTS[row.when], { date: interfaceDate(row.dueOn) }) }] }));
  registerActionDialog('choose_contact', ChooseContactDialog);
}
