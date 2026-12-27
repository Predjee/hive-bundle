import React from 'react';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { helpToolbarItem, helpViewOfRoute } from './helpToolbarItem';
import navigationRegistry from 'sulu-admin-bundle/containers/Navigation/registries/navigationRegistry';
import HelpPanel from './HelpPanel';
import { labelOf } from './screenTitle';
import styles from './ScreenTitle.scss';

const h = React.createElement;

/**
 * `withToolbar` for a Hive view that draws its own toolbar: Help goes last, and its panel opens beside the view. A screen
 * of the menu is titled as it is there.
 * `toolbar` is called on the view, as with `withToolbar`.
 */
export default function withHelp(View, toolbar) {
  const Toolbarred = withToolbar(View, function () {
    const config = toolbar.call(this);
    const view = helpViewOfRoute(this.props.router);

    return { ...config, items: [...(config.items ?? []), ...(view ? [helpToolbarItem(view)] : [])] };
  });

  function Helped(props) {
    const view = helpViewOfRoute(props.router);
    const title = labelOf(navigationRegistry.getAll(), props.router?.route?.name);

    return h(React.Fragment, null, title ? h('h1', { className: styles.title }, title) : null, h(Toolbarred, props), view ? h(HelpPanel, { view, router: props.router }) : null);
  }
  Helped.displayName = `withHelp(${View.displayName ?? View.name ?? 'View'})`;

  return Helped;
}
