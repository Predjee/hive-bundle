import React from 'react';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { helpToolbarItem, helpViewOfRoute } from './helpToolbarItem';
import HelpPanel from './HelpPanel';

const h = React.createElement;

/**
 * `withToolbar` for a Hive view that draws its own toolbar: Help goes last, and its panel opens beside the view.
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

    return h(React.Fragment, null, h(Toolbarred, props), view ? h(HelpPanel, { view, router: props.router }) : null);
  }
  Helped.displayName = `withHelp(${View.displayName ?? View.name ?? 'View'})`;

  return Helped;
}
