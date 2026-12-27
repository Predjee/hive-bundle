import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Badge } from '../../shared/ui';
import { parseScore, scoreTone } from './completeness';

const h = React.createElement;

/** "8 of 10" as a badge: green when complete, amber when something is missing. */
export default class CompletenessFieldTransformer {
  transform(value) {
    const score = parseScore(value);

    return score === null ? null : h(Badge, { tone: scoreTone(score) }, translate('yiggle_hive.catalog.product.score', score));
  }
}
