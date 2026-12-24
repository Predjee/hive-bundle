import { formToolbarActionRegistry, listToolbarActionRegistry } from 'sulu-admin-bundle/views';
import HelpListToolbarAction from './HelpListToolbarAction';
import HelpToolbarAction from './HelpToolbarAction';

import { HELP_ACTION } from './helpToolbarItem';

export { HELP_ACTION, helpToolbarItem, helpViewOfRoute } from './helpToolbarItem';

export { default as HelpPanel } from './HelpPanel';
export { helpPanel, toggleHelp } from './helpPanelState';
export { default as withHelp } from './withHelp';

export function registerHelp() {
  formToolbarActionRegistry.add(HELP_ACTION, HelpToolbarAction);
  listToolbarActionRegistry.add(HELP_ACTION, HelpListToolbarAction);
}
