<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadataVisitorInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsConditions;

/**
 * Who may see a product and not change it reads the page; otherwise somebody fills it in and finds no button to save.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_admin.form_metadata_visitor')]
final readonly class ReadOnlyFieldsVisitor implements FormMetadataVisitorInterface
{
    #[\Override]
    public function visitFormMetadata(FormMetadata $formMetadata, string $locale, array $metadataOptions = []): void
    {
        if ($formMetadata->getKey() !== CatalogAdminKeys::FORM_PRODUCT) {
            return;
        }
        foreach (FormFields::in($formMetadata->getItems()) as $field) {
            if ($field->getDisabledCondition() !== 'true') {
                $field->setDisabledCondition(SettingsConditions::disabledFor(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $field->getDisabledCondition()));
            }
        }
    }
}
