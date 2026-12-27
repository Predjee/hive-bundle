/** What the menu calls the screen of a view; null for a screen that is opened from another one. */
export function labelOf(items, view) {
  for (const item of items) {
    const label = item.items?.length ? labelOf(item.items, view) : item.view === view && item.label;
    if (label) return label;
  }

  return null;
}
