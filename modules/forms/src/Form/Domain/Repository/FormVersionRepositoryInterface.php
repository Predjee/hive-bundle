<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\FormVersion;

/**
 * @internal
 */
interface FormVersionRepositoryInterface
{
    /**
     * The one that went live last, also when it is not flushed yet.
     */
    public function latest(FormInterface $form): ?FormVersion;

    public function find(FormInterface $form, int $number): ?FormVersion;

    /**
     * @return list<FormVersion> newest first
     */
    public function of(FormInterface $form): array;

    /**
     * The caller flushes.
     */
    public function add(FormVersion $version): void;

    /**
     * Removes the versions of a form before this number.
     */
    public function forgetBefore(FormInterface $form, int $number): void;
}
