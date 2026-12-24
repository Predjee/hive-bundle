import React from 'react';
import CreatableField, { localeOf } from './CreatableField';
import { createProductType, loadProductTypeOptions } from './createRequests';

const h = React.createElement;

/** The type of a new product; a missing type is created with its name only, its properties set later. */
export default function ProductTypeField(props) {
  const locale = localeOf(props.formInspector);

  return h(CreatableField, {
    props, kind: 'type', multiple: false, right: 'productTypes', load: () => loadProductTypeOptions(locale), create: (text) => createProductType(text, locale),
  });
}
