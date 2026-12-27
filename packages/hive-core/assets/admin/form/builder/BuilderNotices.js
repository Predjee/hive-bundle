import React from 'react';
import { observer } from 'mobx-react';
import { icon, iconButton, labelList, t } from './builderParts';
import classes from './builder.scss';

const h = React.createElement;

/** While saved changes are not live, what is here differs from what visitors see. */
export const ChangesWaitingNotice = observer(function ChangesWaitingNotice({ store }) {
  return store.props.formInspector?.getValueByPath('/changesWaiting') === true
    ? h('p', { role: 'status', className: classes.liveForm }, t('changes_waiting'))
    : null;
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
