import React from 'react';

const h = React.createElement;

/** A closed property row in a product type shows the property's name ("General › Material"), as Sulu does for a select. */
export default class PropertyBlockPreviewTransformer {
  transform(value, schema) {
    const option = (schema?.options?.values?.value ?? []).find((one) => one.name === value);

    return option ? h('p', null, option.title ?? option.name) : null;
  }
}
