import React, { useState } from 'react';
import CreatableField, { localeOf } from './CreatableField';
import NewTypeAxes from './NewTypeAxes';
import { createProductType, loadProductTypeOptions } from './createRequests';

const h = React.createElement;

/** The type of a new product; a missing type is created here, and then asks what its variants differ in. */
export default function ProductTypeField(props) {
  const locale = localeOf(props.formInspector);
  const [created, setCreated] = useState(null);
  const create = (text) => createProductType(text, locale).then((type) => {
    setCreated(type.value);

    return type;
  });

  return h(React.Fragment, null,
    h(CreatableField, {
      props, kind: 'type', multiple: false, right: 'productTypes', load: () => loadProductTypeOptions(locale), create,
    }),
    created && props.value === created ? h(NewTypeAxes, { typeId: created, locale }) : null);
}
