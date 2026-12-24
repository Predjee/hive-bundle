import React from 'react';
import CreatableField, { localeOf } from './CreatableField';
import { createCategory, loadCategoryOptions } from './createRequests';

const h = React.createElement;

/** A product's categories by path; a missing one is created at the top level, to move where it belongs later. */
export default function CategoryPickerField(props) {
  const locale = localeOf(props.formInspector);

  return h(CreatableField, {
    props, kind: 'category', multiple: true, right: 'categories', load: () => loadCategoryOptions(locale), create: (text) => createCategory(text, locale),
  });
}
