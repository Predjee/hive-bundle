import React, { useEffect, useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Hint, Note, PillChoices } from '../../shared/ui';
import { loadVaryingProperties, varyTypeIn } from './createRequests';
import styles from './Fields.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.catalog.create.${key}`);

/**
 * Under a product type made just now: what its variants differ in, set on the type at once, while it has no products
 * and its axes can still change. Leaving it empty makes a type without variants.
 */
export default function NewTypeAxes({ typeId, locale }) {
  const [properties, setProperties] = useState([]);
  const [chosen, setChosen] = useState([]);
  const [failure, setFailure] = useState(null);
  useEffect(() => {
    loadVaryingProperties(locale).then(setProperties).catch(() => {});
  }, [locale]);
  if (properties.length === 0) {
    return null;
  }
  const change = (next) => {
    setChosen(next);
    setFailure(null);
    varyTypeIn(typeId, next, locale).catch((error) => setFailure(error.message || t('failed')));
  };

  return h('div', { className: styles.axes },
    h(PillChoices, { name: 'hive-new-type-axes', legend: t('varies_in'), multiple: true, value: chosen, choices: properties, onChange: change }),
    h(Hint, null, t('varies_in_help')),
    failure ? h(Note, { tone: 'attention' }, failure) : null);
}
