<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Form;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

final class InMemoryFormBrands implements FormBrandRepositoryInterface
{
    /**
     * @var array<string, BrandOverrides>
     */
    private array $brands = [];

    #[\Override]
    public function overridesOf(FormInterface $form): BrandOverrides
    {
        return $this->brands[$form->getUuid()] ?? BrandOverrides::none();
    }

    #[\Override]
    public function save(FormInterface $form, ?BrandColor $primaryColor, ?BrandLogo $logo): void
    {
        $this->brands[$form->getUuid()] = new BrandOverrides($primaryColor === null ? [] : [
            'primary' => $primaryColor,
        ], logo: $logo);
    }

    #[\Override]
    public function countWithOwnColor(): int
    {
        return \count(array_filter($this->brands, static fn (BrandOverrides $brand): bool => isset($brand->colors['primary'])));
    }
}
