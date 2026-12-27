<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * An order line source whose lines depend on the answers, such as goods the customer collects. `lines()` is asked
 * without them.
 *
 * @api
 */
interface AnsweredOrderLinesInterface extends OrderLineSourceInterface
{
    /**
     * @param array<string, mixed> $answers per step uuid, without the answers of hidden fields
     *
     * @return list<SourceLine>
     */
    public function linesWith(FormInterface $form, array $answers): array;
}
