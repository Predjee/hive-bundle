<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
interface FormsWithoutContactsInterface
{
    public function contains(FormInterface $form): bool;

    /**
     * The caller flushes.
     */
    public function add(FormInterface $form): void;

    /**
     * The caller flushes.
     */
    public function remove(FormInterface $form): void;
}
