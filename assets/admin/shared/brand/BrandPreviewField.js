import React from 'react';
import { observer } from 'mobx-react';
import { toJS } from 'mobx';
import { translate } from 'sulu-admin-bundle/utils';
import { previewValues } from './brandPreview';
import classes from './BrandPreviewField.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.brand.house_style.preview.${key}`);

function Sample({ label, children }) {
  return h('figure', { className: classes.sample },
    h('figcaption', { className: classes.label }, label),
    h('div', { className: classes.canvas }, children));
}

function BrandPreviewField({ formInspector }) {
  const { colors, radii, bodyFont, headingFont } = previewValues(toJS(formInspector?.formStore?.data));

  return h('div', {
    className: classes.preview,
    role: 'group',
    'aria-label': t('title'),
    style: {
      '--brand-primary': colors.primary,
      '--brand-on-primary': colors.onPrimary,
      '--brand-primary-text': colors.primaryText,
      '--brand-text': colors.text,
      '--brand-muted': colors.muted,
      '--brand-border': colors.border,
      '--brand-surface': colors.surface,
      '--brand-background': colors.background,
      '--brand-danger': colors.danger,
      '--brand-radius-small': radii.small,
      '--brand-radius-medium': radii.medium,
      '--brand-radius-large': radii.large,
      '--brand-font-body': bodyFont,
      '--brand-font-heading': headingFont,
    },
  },
  h(Sample, { label: t('form') },
    h('div', { className: classes.card },
      h('p', { className: classes.heading }, t('form_heading')),
      h('p', { className: classes.help }, t('form_help')),
      h('span', { className: classes.input }, t('form_input')),
      h('p', { className: classes.error }, t('form_error')),
      h('span', { className: classes.button }, t('form_button')))),
  h(Sample, { label: t('mail') },
    h('div', { className: classes.mail },
      h('p', { className: classes.mailHeading }, t('mail_heading')),
      h('p', { className: classes.body }, t('mail_body')),
      h('span', { className: classes.link }, t('mail_link')))),
  h(Sample, { label: t('invoice') },
    h('div', { className: classes.invoice },
      h('p', { className: classes.invoiceHeading }, t('invoice_heading')),
      h('p', { className: classes.help }, t('invoice_body')))));
}

export default observer(BrandPreviewField);
