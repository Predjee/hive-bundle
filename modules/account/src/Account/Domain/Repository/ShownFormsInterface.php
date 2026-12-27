<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The caller flushes.
 *
 * @internal
 */
interface ShownFormsInterface
{
    public function contains(FormInterface $form): bool;

    public function add(FormInterface $form): void;

    public function remove(FormInterface $form): void;
}
