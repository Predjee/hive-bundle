import React from 'react';
import { observer } from 'mobx-react';
import { toJS } from 'mobx';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge } from '../../shared/ui';
import { DESCRIPTION_LIMIT, TITLE_LIMIT, snippetOf } from './searchSnippet';
import styles from './SearchSnippet.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.catalog.search.${key}`, parameters);

function Count({ label, length, limit }) {
  return h('span', { className: length > limit ? styles.over : styles.count }, t('count', { label, length, limit }));
}

/**
 * The search result the page gets while the editor types, with the lengths search engines cut off at. The fields to
 * read come from the form metadata: `title_field`, and `description_field` and `slug_field` when the page has them.
 */
function SearchSnippetField({ formInspector, schemaOptions }) {
  const snippet = snippetOf(toJS(formInspector?.formStore?.data) ?? {}, {
    titleField: schemaOptions?.title_field?.value,
    descriptionField: schemaOptions?.description_field?.value,
    slugField: schemaOptions?.slug_field?.value,
  });

  return h('figure', { className: styles.snippet, 'aria-label': t('preview') },
    h('figcaption', { className: styles.caption }, t('preview'), snippet.hidden ? h(Badge, { tone: 'warning' }, t('not_indexed')) : null),
    h('p', { className: styles.path }, `… › ${snippet.path}`),
    h('p', { className: styles.title }, snippet.title || t('no_title')),
    h('p', { className: styles.description }, snippet.description || t('no_description')),
    h('p', { className: styles.counts },
      h(Count, { label: t('title'), length: snippet.titleLength, limit: TITLE_LIMIT }),
      h(Count, { label: t('description'), length: snippet.descriptionLength, limit: DESCRIPTION_LIMIT })),
    snippet.usesName ? h('p', { className: styles.note }, t('uses_name')) : null);
}

export default observer(SearchSnippetField);
