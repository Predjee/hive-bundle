import React from 'react';
import { observer } from 'mobx-react';
import { interfaceDate } from '../../shared/interfaceLocale';
import { Button, Note } from '../../shared/ui';
import { t } from './editorText';
import { VIEWING_BACK_ID } from './InvoiceLayoutStore';
import styles from './InvoiceLayoutEditor.scss';

const h = React.createElement;

/** The version in use and the way to the earlier ones; while one is viewed, the way back. */
function VersionLine({ store }) {
  if (store.viewing) {
    const viewed = store.viewing.layout.version;

    return h('div', { className: styles.viewing },
      h(Note, null, t('viewing_version', { number: viewed.number, date: interfaceDate(viewed.savedAt) })),
      h('div', { className: styles.viewingActions },
        h(Button, { id: VIEWING_BACK_ID, small: true, icon: 'chevronLeft', onClick: store.showVersions }, t('versions_back_to_list')),
        h(Button, { small: true, variant: 'ghost', onClick: store.backToLayout }, t('versions_back'))));
  }

  const { version } = store.data.layout;

  return h('div', { className: styles.version },
    h('p', null, version ? t('version', { number: version.number, date: interfaceDate(version.savedAt) }) : t('version_none')),
    version ? h(Button, { small: true, variant: 'ghost', icon: 'list', onClick: store.showVersions }, t('versions_show')) : null);
}

export default observer(VersionLine);
