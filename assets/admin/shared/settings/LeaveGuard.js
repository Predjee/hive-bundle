import { action, extendObservable } from 'mobx';

// Holds a route change away from unsaved changes until the editor confirms it; Sulu's router asks through an update
// route hook and repeats the change once it is allowed.
export default class LeaveGuard {
  constructor(hasUnsavedChanges) {
    this.hasUnsavedChanges = hasUnsavedChanges;
    extendObservable(this, { open: false });
  }

  check = action((route, attributes, updateRouteMethod) => {
    if (!this.hasUnsavedChanges()) {
      return true;
    }
    if (this.open && this.postponed?.route === route && this.postponed?.updateRouteMethod === updateRouteMethod) {
      return true;
    }
    if (!route && !attributes && !updateRouteMethod) {
      return false;
    }
    this.postponed = { route, attributes, updateRouteMethod };
    this.open = true;

    return false;
  });

  cancel = action(() => {
    this.open = false;
    this.postponed = undefined;
  });

  confirm = action(() => {
    const { route, attributes, updateRouteMethod } = this.postponed ?? {};
    if (updateRouteMethod && route) {
      updateRouteMethod(route.name, attributes);
    }
    this.postponed = undefined;
    this.open = false;
  });
}
