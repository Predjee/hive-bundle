<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Search;

use CmsIg\Seal\Schema\Field;
use CmsIg\Seal\Schema\Index;
use CmsIg\Seal\Schema\Loader\LoaderInterface;
use CmsIg\Seal\Schema\Schema;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Application\Search\CatalogNumberInterface;

/**
 * Adds the catalogue's index to the default SEAL engine. Its fields read nothing from the database, so the
 * schema is the same before the bundle's tables exist and after any change to the catalogue's setup.
 *
 * @internal
 */
#[AsDecorator('cmsig_seal.schema_loader.default', onInvalid: ContainerInterface::IGNORE_ON_INVALID_REFERENCE)]
final readonly class CatalogSchemaLoader implements LoaderInterface
{
    /**
     * @param iterable<CatalogNumberInterface> $added
     */
    public function __construct(
        #[AutowireDecorated]
        private LoaderInterface $inner,
        #[AutowireIterator(CatalogNumberInterface::class)]
        private iterable $added = [],
    ) {
    }

    #[\Override]
    public function load(): Schema
    {
        $indexes = $this->inner->load()->indexes;
        $indexes[CatalogIndexFields::INDEX] = new Index(CatalogIndexFields::INDEX, [
            CatalogIndexFields::ID => new Field\IdentifierField(CatalogIndexFields::ID),
            CatalogIndexFields::PRODUCT => new Field\TextField(CatalogIndexFields::PRODUCT, searchable: false, filterable: true),
            CatalogIndexFields::LOCALE => new Field\TextField(CatalogIndexFields::LOCALE, searchable: false, filterable: true),
            CatalogIndexFields::PRODUCT_TYPE => new Field\TextField(CatalogIndexFields::PRODUCT_TYPE, searchable: false, filterable: true, facet: true),
            CatalogIndexFields::CATEGORIES => new Field\TextField(CatalogIndexFields::CATEGORIES, multiple: true, searchable: false, filterable: true),
            CatalogIndexFields::NAME => new Field\TextField(CatalogIndexFields::NAME, sortable: true),
            CatalogIndexFields::TEXT => new Field\TextField(CatalogIndexFields::TEXT, multiple: true),
            CatalogIndexFields::VALUES => new Field\TextField(CatalogIndexFields::VALUES, multiple: true, searchable: false, filterable: true, facet: true),
            CatalogIndexFields::FITS => new Field\TextField(CatalogIndexFields::FITS, multiple: true, searchable: false, filterable: true),
            CatalogIndexFields::SHOWN => new Field\BooleanField(CatalogIndexFields::SHOWN, filterable: true),
            CatalogIndexFields::CHANNELS => new Field\TextField(CatalogIndexFields::CHANNELS, multiple: true, searchable: false, filterable: true),
            CatalogIndexFields::AVAILABLE => new Field\BooleanField(CatalogIndexFields::AVAILABLE, filterable: true),
            ...self::numberFields(),
            ...$this->addedFields(),
        ]);

        return new Schema($indexes);
    }

    /**
     * The same two for each number another slice adds.
     *
     * @return array<string, Field\IntegerField>
     */
    private function addedFields(): array
    {
        $fields = [];
        foreach ($this->added as $number) {
            $field = CatalogIndexFields::added($number::key());
            $sort = CatalogIndexFields::sortAdded($number::key());
            $fields[$field] = new Field\IntegerField($field, multiple: true, filterable: true);
            $fields[$sort] = new Field\IntegerField($sort, sortable: true);
        }

        return $fields;
    }

    /**
     * One multi-valued field to filter on and one with the lowest value to sort on, per search slot.
     *
     * @return array<string, Field\IntegerField>
     */
    private static function numberFields(): array
    {
        $fields = [];
        for ($slot = 0; $slot < CatalogIndexFields::NUMBER_SLOTS; ++$slot) {
            $fields[CatalogIndexFields::number($slot)] = new Field\IntegerField(CatalogIndexFields::number($slot), multiple: true, filterable: true);
            $fields[CatalogIndexFields::sortNumber($slot)] = new Field\IntegerField(CatalogIndexFields::sortNumber($slot), sortable: true);
        }

        return $fields;
    }
}
