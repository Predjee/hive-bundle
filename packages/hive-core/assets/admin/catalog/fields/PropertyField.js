import React, { useRef, useState } from 'react';
import CreatableField, { localeOf } from './CreatableField';
import NewPropertyKind from './NewPropertyKind';

const h = React.createElement;

/** A product type's property: chosen from the catalogue's properties, or made here with the kind it holds. */
export default function PropertyField(props) {
  const locale = localeOf(props.formInspector);
  const [making, setMaking] = useState(null);
  const finish = useRef(null);
  const options = (props.schemaOptions?.values?.value ?? []).map((property) => ({ value: property.name, label: property.title ?? property.name }));
  const create = (text) => new Promise((resolve) => {
    finish.current = resolve;
    setMaking(text);
  });
  const done = (property) => {
    finish.current?.(property);
    finish.current = null;
    setMaking(null);
  };

  return h(React.Fragment, null,
    h(CreatableField, { props, kind: 'property', multiple: false, right: 'properties', load: () => options, create }),
    making === null ? null : h(NewPropertyKind, { text: making, locale, onDone: done }));
}
