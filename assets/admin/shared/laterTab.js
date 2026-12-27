/** A new tab for a page that is not there yet. Open it in the click itself, so pop-up blockers let it through. */
export default function laterTab() {
  const tab = window.open('', '_blank');

  return {
    go: (url) => {
      if (tab) {
        tab.opener = null;
        tab.location.href = url;
      } else {
        window.open(url, '_blank', 'noopener');
      }
    },
    close: () => tab?.close(),
  };
}
