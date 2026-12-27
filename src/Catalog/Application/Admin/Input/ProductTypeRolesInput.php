<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Serializer\Attribute\SerializedName;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;

/**
 * Which property of a product type plays which role; the roles are always the ones sent.
 *
 * @internal
 */
final class ProductTypeRolesInput
{
    #[SerializedName('role_image')]
    public ?string $imageRole = null;

    #[SerializedName('role_description')]
    public ?string $descriptionRole = null;

    #[SerializedName('role_goes_with')]
    public ?string $goesWithRole = null;

    #[SerializedName('role_content')]
    public ?string $contentRole = null;

    #[SerializedName('role_weight')]
    public ?string $weightRole = null;

    #[SerializedName('role_brand')]
    public ?string $brandRole = null;

    #[SerializedName('role_barcode')]
    public ?string $barcodeRole = null;

    #[SerializedName('role_download')]
    public ?string $downloadRole = null;

    public static function with(AttributeRole $role, string $propertyId): self
    {
        $input = new self();
        match ($role) {
            AttributeRole::Image => $input->imageRole = $propertyId,
            AttributeRole::Description => $input->descriptionRole = $propertyId,
            AttributeRole::GoesWith => $input->goesWithRole = $propertyId,
            AttributeRole::Content => $input->contentRole = $propertyId,
            AttributeRole::Weight => $input->weightRole = $propertyId,
            AttributeRole::Brand => $input->brandRole = $propertyId,
            AttributeRole::Barcode => $input->barcodeRole = $propertyId,
            AttributeRole::Download => $input->downloadRole = $propertyId,
        };

        return $input;
    }

    /**
     * @return array<string, string> the property id per role, for the roles given
     */
    public function roles(): array
    {
        return array_filter([
            AttributeRole::Image->value => $this->imageRole,
            AttributeRole::Description->value => $this->descriptionRole,
            AttributeRole::GoesWith->value => $this->goesWithRole,
            AttributeRole::Content->value => $this->contentRole,
            AttributeRole::Weight->value => $this->weightRole,
            AttributeRole::Brand->value => $this->brandRole,
            AttributeRole::Barcode->value => $this->barcodeRole,
            AttributeRole::Download->value => $this->downloadRole,
        ], static fn (?string $id): bool => $id !== null && $id !== '');
    }
}
