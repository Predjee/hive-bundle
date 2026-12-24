import React from 'react';
import CreatableField, { localeOf } from './CreatableField';
import { offerChoice } from './createRequests';

const h = React.createElement;

/** A choice property's value, from its own choices; a missing choice is added to the property. */
export default function ChoiceField(props) {
  const { schemaOptions } = props;
  const locale = localeOf(props.formInspector);
  const options = (schemaOptions?.values?.value ?? []).map((choice) => ({ value: choice.name, label: choice.title ?? choice.name }));

  return h(CreatableField, {
    props,
    kind: 'choice',
    multiple: schemaOptions?.multiple?.value === true,
    right: 'choices',
    load: () => options,
    create: (text) => offerChoice(schemaOptions?.property?.value, text, locale),
  });
}
