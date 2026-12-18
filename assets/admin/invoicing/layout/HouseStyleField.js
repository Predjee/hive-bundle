import React from 'react';
import { Button, Note } from '../../shared/ui';
import { serverLabel, t } from './editorText';
import { Field } from './LayoutFields';
import styles from './HouseStyleField.scss';

const h = React.createElement;

/**
 * The colour, fonts and logo come from the house style and are changed there; a version keeps them as they were when
 * it was saved, so the note says when saving again would change new invoices.
 */
export default function HouseStyleField({ houseStyle, kept, hasLogo, readOnly, router }) {
  const shown = kept ?? houseStyle;

  return h(Field, { id: 'yh-il-house-style', label: t('house_style'), help: t('house_style_help') },
    h('div', { className: styles.houseStyle },
      shown?.accent
        ? h('dl', { className: styles.facts },
          h('dt', null, t('accent_color')),
          h('dd', null, h('span', { className: styles.swatch, style: { '--hive-sample': shown.accent }, 'aria-hidden': 'true' }), shown.accent),
          h('dt', null, t('font_body')),
          h('dd', null, shown.body?.family ?? shown.body),
          h('dt', null, t('font_heading')),
          h('dd', null, shown.heading?.family ?? shown.heading),
          h('dt', null, t('logo')),
          h('dd', null, t(hasLogo ? 'logo_kept' : 'logo_none')))
        : null,
      !kept && houseStyle?.problem ? h(Note, { tone: 'attention' }, serverLabel(houseStyle.problem)) : null,
      !kept && houseStyle?.changed ? h(Note, null, t('house_style_changed')) : null,
      router && !readOnly
        ? h(Button, { skin: 'secondary', onClick: () => router.navigate(houseStyle.view) }, t('house_style_open'))
        : null));
}
