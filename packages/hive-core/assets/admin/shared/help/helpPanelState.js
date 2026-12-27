import { action, observable } from 'mobx';

/**
 * Which screen's help is open; one panel at a time, kept while the editor works on the screen. `returnTo` is the
 * element that had focus when it opened.
 */
export const helpPanel = observable({ view: null, returnTo: null });

export const openHelp = action((view) => {
  helpPanel.returnTo = document.activeElement;
  helpPanel.view = view;
});

export const closeHelp = action(() => {
  const target = helpPanel.returnTo;
  helpPanel.view = null;
  helpPanel.returnTo = null;
  target?.focus?.();
});

export const toggleHelp = (view) => (helpPanel.view === view ? closeHelp() : openHelp(view));
