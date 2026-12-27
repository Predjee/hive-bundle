<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\PropertyFieldMetadata;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * Adds, for an operation that asks for values, the product form's field of every property, shown when that property
 * is chosen. Value fields are never required here, so the form's schema needs no change.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_visitor')]
final readonly class BulkValueFields implements FormMetadataVisitorInterface
{
    public function __construct(
        private BulkOperations $operations,
        private AttributeRepositoryInterface $attributes,
        private PropertyFieldMetadata $properties,
    ) {
    }

    /**
     * @param array<string, mixed> $metadataOptions
     */
    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ($formMetadata->getKey() !== CatalogAdminKeys::FORM_BULK_EDIT) {
            return;
        }
        foreach ($this->operations->all() as $key => $operation) {
            $fields = new BulkFields(new SettingsSectionBuilder($key));
            $operation->fields($fields);
            if ($fields->valuesFor() !== null) {
                $formMetadata->addItem($this->values($key, $fields->valuesFor(), $locale));
            }
        }
    }

    private function values(string $key, string $propertyField, string $locale): SectionMetadata
    {
        $section = new SectionMetadata($key . '_values');
        $section->setVisibleCondition(BulkEditForm::chosen($key));
        foreach ($this->attributes->all() as $attribute) {
            foreach ($this->properties->fields($attribute, $locale) as $field) {
                $field->setRequired(false);
                $field->setVisibleCondition(BulkEditForm::chosen($key) . \sprintf(" && %s == '%s'", $propertyField, $attribute->getCode()->value));
                $section->addItem($field);
            }
        }

        return $section;
    }
}
