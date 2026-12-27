import { toJS } from 'mobx';
import { translate } from 'sulu-admin-bundle/utils';
import { helpPanel, toggleHelp } from './helpPanelState';
import { helpViewOf } from './helpModel';

export const HELP_ACTION = 'yiggle_hive.help';

/** For a view that draws its own toolbar: the help view its route names, or null. */
export const helpViewOfRoute = (router) => helpViewOf(toJS(router?.route?.options?.toolbarActions), HELP_ACTION);

export function helpToolbarItem(view) {
  return {
    type: 'button',
    label: translate('yiggle_hive.help.button'),
    icon: 'su-information',
    active: helpPanel.view === view,
    onClick: () => toggleHelp(view),
  };
}
