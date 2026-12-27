<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A customer withdrew from an order, or from part of it, through the withdrawal form. Dispatched synchronously, once per
 * withdrawal that names an order, after it is stored. It cancels and refunds nothing.
 *
 * @api
 */
final readonly class OrderWithdrawnEvent
{
    /**
     * @param SubmissionInterface $withdrawal the submission of the withdrawal form, with the customer's words
     */
    public function __construct(
        public OrderInterface $order,
        public SubmissionInterface $withdrawal,
    ) {
    }
}
