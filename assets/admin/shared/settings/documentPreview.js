import { sidebarRegistry } from 'sulu-admin-bundle/containers';

const PREVIEW = 'sulu_preview.preview';

/**
 * Sulu's live preview beside a saved record whose view asks for it (`preview` option), when the host runs Sulu's
 * preview. Called with the document as `this`, as `withSidebar` does.
 */
export default function documentPreview() {
  const { router } = this.props;
  const available = sidebarRegistry.has(PREVIEW) && !sidebarRegistry.isDisabled(PREVIEW);
  if (!router.route.options.preview || !available || !this.formStore.id) {
    return null;
  }

  return {
    view: PREVIEW,
    sizes: ['medium', 'large'],
    props: { router, formStore: this.formStore, key: this.formStore.resourceKey },
  };
}
