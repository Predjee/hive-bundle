<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * A product's search engine texts in one language, with the result they give.
 *
 * @internal
 */
final readonly class SearchEngineSection
{
    /**
     * Name, field type, label, help and width.
     */
    private const array FIELDS = [
        ['seoTitle', 'text_line', 'yiggle_hive.catalog.search.title', 'yiggle_hive.catalog.search.title_info', 12],
        ['seoDescription', 'text_area', 'yiggle_hive.catalog.search.description', 'yiggle_hive.catalog.search.description_info', 12],
        ['seoSlug', 'text_line', 'yiggle_hive.catalog.search.slug', 'yiggle_hive.catalog.search.slug_info', 12],
        ['seoNoIndex', 'checkbox', 'yiggle_hive.catalog.search.no_index', 'yiggle_hive.catalog.search.no_index_info', 6],
        ['seoHideInSitemap', 'checkbox', 'yiggle_hive.catalog.search.hide_in_sitemap', 'yiggle_hive.catalog.search.hide_in_sitemap_info', 6],
    ];

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function in(string $locale): SectionMetadata
    {
        $section = new SectionMetadata('search');
        $section->setLabel($this->trans('yiggle_hive.catalog.search.section', $locale), $locale);
        $section->addItem(self::snippet($locale));
        foreach (self::FIELDS as [$name, $type, $label, $help, $colSpan]) {
            $field = new FieldMetadata($name);
            $field->setType($type);
            $field->setLabel($this->trans($label, $locale), $locale);
            $field->setDescription($this->trans($help, $locale), $locale);
            $field->setColSpan($colSpan);
            $section->addItem($field);
        }

        return $section;
    }

    private static function snippet(string $locale): FieldMetadata
    {
        $snippet = new FieldMetadata('searchSnippet');
        $snippet->setType(CatalogAdminKeys::SEARCH_SNIPPET);
        $snippet->setLabel('', $locale);
        $snippet->setColSpan(12);
        foreach ([
            'title_field' => ProductFormData::field(Attribute::NAME),
            'description_field' => ProductFormData::field('description'),
        ] as $name => $value) {
            $option = new OptionMetadata();
            $option->setName($name);
            $option->setValue($value);
            $snippet->addOption($option);
        }

        return $snippet;
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans($key, [], 'admin', $locale);
    }
}
