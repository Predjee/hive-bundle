<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Search;

use CmsIg\Seal\Schema\Field;
use CmsIg\Seal\Schema\Index;
use CmsIg\Seal\Schema\Loader\LoaderInterface;
use CmsIg\Seal\Schema\Schema;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * Adds the catalogue's index to the default SEAL engine, with a field for every filterable number property. Making a
 * number filterable changes the schema; the index is then created again by a reindex.
 *
 * @internal
 */
#[AsDecorator('cmsig_seal.schema_loader.default', onInvalid: ContainerInterface::IGNORE_ON_INVALID_REFERENCE)]
final readonly class CatalogSchemaLoader implements LoaderInterface
{
    public function __construct(
        #[AutowireDecorated]
        private LoaderInterface $inner,
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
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
            CatalogIndexFields::PRODUCT_TYPE => new Field\TextField(CatalogIndexFields::PRODUCT_TYPE, searchable: false, filterable: true),
            CatalogIndexFields::CATEGORIES => new Field\TextField(CatalogIndexFields::CATEGORIES, multiple: true, searchable: false, filterable: true),
            CatalogIndexFields::NAME => new Field\TextField(CatalogIndexFields::NAME, sortable: true),
            CatalogIndexFields::TEXT => new Field\TextField(CatalogIndexFields::TEXT, multiple: true),
            CatalogIndexFields::VALUES => new Field\TextField(CatalogIndexFields::VALUES, multiple: true, searchable: false, filterable: true, facet: true),
            CatalogIndexFields::SHOWN => new Field\BooleanField(CatalogIndexFields::SHOWN, filterable: true),
            ...$this->numberFields(),
        ]);

        return new Schema($indexes);
    }

    /**
     * One multi-valued field to filter on and one with the lowest value to sort on, per filterable number.
     *
     * @return array<string, Field\IntegerField>
     */
    private function numberFields(): array
    {
        try {
            $attributes = $this->attributes->all();
        } catch (TableNotFoundException) {
            // Sulu's own build loads the search schema before the bundle's tables exist; there are no properties yet.
            return [];
        }
        $fields = [];
        foreach ($attributes as $attribute) {
            if ($attribute->isFilterable() && $this->types->has($attribute->getType()) && $this->types->get($attribute->getType())->filterKind($attribute->getSettings()) === FilterKind::Range) {
                $name = CatalogIndexFields::number($attribute->getCode()->value);
                $fields[$name] = new Field\IntegerField($name, multiple: true, filterable: true);
                $sort = CatalogIndexFields::sortNumber($attribute->getCode()->value);
                $fields[$sort] = new Field\IntegerField($sort, sortable: true);
            }
        }

        return $fields;
    }
}
