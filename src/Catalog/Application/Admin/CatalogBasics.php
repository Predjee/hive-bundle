<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * The tab *General* and the property `name` every product type starts with. The release migration adds them, but a
 * host whose schema was made another way (Sulu's `sulu:build` runs `doctrine:schema:create`) has none, so the write
 * paths that need them make them on first use, labelled in every site language.
 *
 * @internal
 */
final readonly class CatalogBasics
{
    public function __construct(
        private AttributeGroupRepositoryInterface $groups,
        private AttributeRepositoryInterface $attributes,
        private ContentLocalesInterface $locales,
        private TranslatorInterface $translator,
    ) {
    }

    public function general(): AttributeGroup
    {
        $general = $this->groups->getByCode(AttributeGroup::GENERAL);
        if ($general !== null) {
            return $general;
        }
        $general = AttributeGroup::create(Code::of(AttributeGroup::GENERAL), $this->labels('yiggle_hive.catalog.basics.general'));
        $this->groups->add($general);

        return $general;
    }

    public function name(): Attribute
    {
        $name = $this->attributes->getByCode(Attribute::NAME);
        if ($name !== null) {
            return $name;
        }
        $name = Attribute::define(Code::of(Attribute::NAME), 'text', $this->general(), $this->labels('yiggle_hive.catalog.basics.name'), AttributeSettings::none(), true);
        $this->attributes->add($name);

        return $name;
    }

    private function labels(string $key): Labels
    {
        $labels = [];
        foreach ($this->locales->all() as $locale) {
            $labels[$locale] = $this->translator->trans($key, [], 'admin', $locale);
        }

        return Labels::of($labels);
    }
}
