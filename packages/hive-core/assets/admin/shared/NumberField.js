import React, { useEffect } from 'react';
import { fieldRegistry } from 'sulu-admin-bundle/containers';

/** Sulu's number field, which starts with its `default_value` like Sulu's selects and switches do. */
export default function NumberField(props) {
  const start = props.schemaOptions?.default_value?.value;
  useEffect(() => {
    if (props.value === undefined && start !== undefined && start !== null) {
      props.onChange(Number(start), { isDefaultValue: true });
    }
  }, []);

  return React.createElement(fieldRegistry.get('number'), props);
}
