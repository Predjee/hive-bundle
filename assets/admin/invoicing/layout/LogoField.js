import React from 'react';
import { observable } from 'mobx';
import { userStore } from 'sulu-admin-bundle/stores';
import { SingleMediaSelectionOverlay } from 'sulu-media-bundle/containers';
import { Button, Icon } from '../../shared/ui';
import { t } from './editorText';
import fieldStyles from './LayoutFields.scss';
import styles from './LogoField.scss';
import { LOGO_KEEP } from './invoiceLayoutState';

const h = React.createElement;

const THUMBNAIL = 'sulu-100x100';

/**
 * The logo is picked from the media library; the server copies the file into the layout version, so replacing the
 * media item later never changes an invoice already issued.
 */
export default function LogoField({ logo, hasSavedLogo, media, readOnly, error, onChange }) {
  const [open, setOpen] = React.useState(false);
  const locale = React.useMemo(() => observable.box(userStore.contentLocale), []);
  const chosen = Number.isInteger(logo) ? media : null;
  const hasLogo = chosen !== null || (logo === LOGO_KEEP && hasSavedLogo);
  const thumbnail = chosen?.thumbnails?.[THUMBNAIL];
  const name = chosen ? chosen.title || chosen.name : (hasLogo ? t('logo_saved') : t('logo_none'));

  return h('div', { className: fieldStyles.field },
    h('span', { className: fieldStyles.label, id: 'yh-il-logo-label' }, t('logo')),
    h('div', { className: styles.logo, role: 'group', 'aria-labelledby': 'yh-il-logo-label' },
      h('span', { className: styles.thumb, 'aria-hidden': 'true' },
        thumbnail ? h('img', { src: thumbnail, alt: '' }) : h(Icon, { name: hasLogo ? 'check' : 'box', size: 18 })),
      h('span', { className: styles.name }, name),
      readOnly ? null : h(Button, { small: true, onClick: () => setOpen(true) }, hasLogo ? t('logo_replace') : t('logo_choose')),
      readOnly || !hasLogo ? null : h(Button, { small: true, variant: 'ghost', onClick: () => onChange(null, null) }, t('logo_remove'))),
    error ? h('p', { className: fieldStyles.error, role: 'alert' }, error) : h('p', { className: fieldStyles.help }, t('logo_help')),
    readOnly ? null : h(SingleMediaSelectionOverlay, {
      open,
      locale,
      types: ['image'],
      onClose: () => setOpen(false),
      onConfirm: (selected) => {
        setOpen(false);
        if (selected?.id) {
          onChange(selected.id, selected);
        }
      },
    }));
}
