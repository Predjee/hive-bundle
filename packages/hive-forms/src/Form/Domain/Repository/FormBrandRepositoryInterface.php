<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

/**
 * @internal
 */
interface FormBrandRepositoryInterface
{
    /**
     * Nothing for a form that sets no brand of its own.
     */
    public function overridesOf(FormInterface $form): BrandOverrides;

    public function save(FormInterface $form, ?BrandColor $primaryColor, ?BrandLogo $logo): void;

    /**
     * Forms that set a main colour of their own instead of the house style's.
     */
    public function countWithOwnColor(): int;
}
