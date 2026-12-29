<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Availability;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission keeps for somebody: places of a form, products of a shop.
 *
 * @api
 * @use-only
 */
interface SubmissionHoldsInterface
{
    /**
     * For the reservation period.
     *
     * @param array<string, mixed> $answers
     *
     * @throws CapacityExceeded
     */
    public function hold(FormInterface $form, SubmissionInterface $submission, array $answers): void;

    public function confirm(SubmissionInterface $submission): void;

    public function release(SubmissionInterface $submission): void;

    /**
     * Gives back these units where the availability keeps count of them. Where it does not, such as the places of a form, everything the submission holds
     * goes back at once: when nothing is left of it, or when it was one place.
     *
     * @param array<string, positive-int> $units by item reference
     * @param bool                        $isAll whether nothing is left of it now
     */
    public function releaseUnits(SubmissionInterface $submission, array $units, bool $isAll = false): void;

    /**
     * What the options of its form keep, such as a ticket or a product somebody chooses in it.
     *
     * @return array<string, string> item references by the value of the option
     */
    public function itemsOfOptions(SubmissionInterface $submission): array;

    /**
     * The largest quantity of one of its items, so a registration with a place on the form and on an option counts
     * once.
     */
    public function heldPlaces(SubmissionInterface $submission): int;

    /**
     * It reserved items of another availability only, such as products of a shop, and no places of a form.
     */
    public function isOrderOfItems(SubmissionInterface $submission): bool;

    /**
     * Items that were sold out by the time its payment completed.
     *
     * @return array<string, int> how many too many, by item reference
     */
    public function itemsOverLimit(SubmissionInterface $submission): array;

    /**
     * Items sold before they are there, which the customer knew.
     *
     * @return array<string, int> how many still have to come in, by item reference
     */
    public function itemsAwaited(SubmissionInterface $submission): array;
}
