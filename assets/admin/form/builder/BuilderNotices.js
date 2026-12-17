import React from 'react';
import { toJS } from 'mobx';
import { observer } from 'mobx-react';
import { icon, iconButton, labelList, t } from './builderParts';
import classes from './builder.scss';

const h = React.createElement;

/** Changes reach visitors as soon as they are saved, so a form with submissions says so. */
export const LiveFormNotice = observer(function LiveFormNotice({ store }) {
  const online = toJS(store.props.formInspector?.getValueByPath('/status')) === 'online';
  if (!online || !(store.usage?.submissions > 0)) {
    return null;
  }

  return h('p', { role: 'status', className: classes.liveForm }, t('live_form'));
});

/** After a move, what depends on the field's old place: conditions, conditions it uses, and mails. */
export const MoveWarning = observer(function MoveWarning({ store }) {
  const warning = store.moveWarning;
  if (!warning) {
    return null;
  }

  return h('div', { role: 'status', className: classes.warning },
    icon('su-exclamation-triangle', classes.warningIcon),
    h('div', { className: classes.warningText },
      warning.dependents.length > 0 ? h('p', { className: classes.warningParagraph }, t('move_warning_dependents', { label: warning.label })) : null,
      warning.dependents.length > 0 ? labelList(warning.dependents) : null,
      warning.sources.length > 0 ? h('p', { className: classes.warningParagraph }, t('move_warning_sources', { label: warning.label })) : null,
      warning.sources.length > 0 ? labelList(warning.sources) : null,
      warning.mail ? h('p', { className: classes.warningParagraph }, t('move_warning_mail', { label: warning.label })) : null),
    iconButton('x', t('dismiss_warning'), store.fields.dismissWarning),
  );
});
