import { translate } from 'sulu-admin-bundle/utils';

const t = (key, parameters) => translate(`yiggle_hive.catalog.create.${key}`, parameters);

/** The words every creatable field of the catalogue uses; `kind` names what it creates ("category", "choice", "type"). */
export function fieldTexts(kind) {
  return {
    create: (text) => t(`new_${kind}`, { text }),
    none: t('none'),
    failed: t('failed'),
    remove: { list: t('chosen'), one: (name) => t('remove', { name }) },
  };
}

export const placeholderOf = (kind) => t(`placeholder_${kind}`);
