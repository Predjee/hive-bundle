<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * What a form is about to order from outside itself, such as a cart.
 *
 * @api
 *
 * @use-only
 */
interface OrderLinesInterface
{
    /**
     * @param array<string, mixed>|null $answers per step uuid, without the answers of hidden fields
     *
     * @return array<string, list<SourceLine>> by source; one that fails adds none
     */
    public function linesFor(FormInterface $form, string $currency, ?array $answers = null): array;
}
