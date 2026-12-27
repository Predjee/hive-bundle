<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
interface VisitorAnswersInterface
{
    /**
     * What the visitor of this request saved in the steps so far; null when nobody is filling the form in, such as in
     * the admin or a worker.
     *
     * @return array<string, array<string, mixed>>|null answers per step uuid
     */
    public function of(FormInterface $form): ?array;
}
