<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
interface FieldFormsInterface
{
    /**
     * The form a saved field is in, also one in the trash.
     */
    public function formOf(string $fieldUuid): ?FormInterface;
}
