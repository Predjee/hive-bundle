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
    public const string DESCRIPTION = 'description';

    public const string PICTURES = 'pictures';

    private const int MAX_PICTURES = 20;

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
        return $this->ensure(Attribute::NAME, 'text', 'yiggle_hive.catalog.basics.name', AttributeSettings::none(), true);
    }

    /**
     * The product description: translated rich text.
     */
    public function description(): Attribute
    {
        return $this->ensure(self::DESCRIPTION, 'rich_text', 'yiggle_hive.catalog.basics.description', AttributeSettings::none(), true);
    }

    /**
     * The product's pictures, the same in every language.
     */
    public function pictures(): Attribute
    {
        return $this->ensure(self::PICTURES, 'media', 'yiggle_hive.catalog.basics.pictures', AttributeSettings::of([
            'imagesOnly' => true,
            'max' => self::MAX_PICTURES,
        ]), false);
    }

    private function ensure(string $code, string $type, string $labelKey, AttributeSettings $settings, bool $translatable): Attribute
    {
        $attribute = $this->attributes->getByCode($code);
        if ($attribute !== null) {
            return $attribute;
        }
        $attribute = Attribute::define(Code::of($code), $type, $this->general(), $this->labels($labelKey), $settings, $translatable);
        $this->attributes->add($attribute);

        return $attribute;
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
