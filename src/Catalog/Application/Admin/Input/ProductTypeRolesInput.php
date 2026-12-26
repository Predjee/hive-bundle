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
final readonly class ProductTypeRolesInput
{
    public function __construct(
        #[SerializedName('role_image')]
        public ?string $imageRole = null,
        #[SerializedName('role_description')]
        public ?string $descriptionRole = null,
        #[SerializedName('role_goes_with')]
        public ?string $goesWithRole = null,
        #[SerializedName('role_content')]
        public ?string $contentRole = null,
        #[SerializedName('role_weight')]
        public ?string $weightRole = null,
    ) {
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
        ], static fn (?string $id): bool => $id !== null && $id !== '');
    }
}
