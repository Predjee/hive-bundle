<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;

/**
 * A product type: its properties in order, the axes its variants differ in, and which property plays which role.
 * A list left out keeps what the type has; the roles are always the ones sent.
 *
 * @internal
 */
final readonly class ProductTypeInput
{
    /**
     * @param list<ProductTypeAttributeInput>|null $attributes
     * @param list<string>|null                    $axes       property ids
     */
    public function __construct(
        public ?string $code = null,
        public ?string $label = null,
        #[Assert\Valid]
        public ?array $attributes = null,
        #[Assert\All([new Assert\Type('string')])]
        public ?array $axes = null,
        public ?string $externalId = null,
        #[SerializedName('role_image')]
        public ?string $imageRole = null,
        #[SerializedName('role_seo_title')]
        public ?string $seoTitleRole = null,
        #[SerializedName('role_seo_description')]
        public ?string $seoDescriptionRole = null,
        public int|string|null $lowStockAt = null,
    ) {
    }

    /**
     * @return array<string, string> the property id per role, for the roles given
     */
    public function roles(): array
    {
        return array_filter([
            AttributeRole::Image->value => $this->imageRole,
            AttributeRole::SeoTitle->value => $this->seoTitleRole,
            AttributeRole::SeoDescription->value => $this->seoDescriptionRole,
        ], static fn (?string $id): bool => $id !== null && $id !== '');
    }
}
