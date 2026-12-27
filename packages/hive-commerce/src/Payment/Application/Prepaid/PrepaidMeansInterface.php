<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Prepaid;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Money a customer paid before, such as a gift card. It pays a part of an order or all of it; what is left is paid online. The order and its tax stay as
 * they are, as it is a way of paying and no discount. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface PrepaidMeansInterface
{
    /**
     * Keeps what it pays for this submission, so nobody spends it twice. Asked again for every new attempt to pay.
     *
     * @return int how much, in minor units, at most what is due; 0 when it pays nothing
     */
    public function hold(SubmissionInterface $submission, Money $due): int;

    /**
     * The order is paid. Also after a release, for a payment that arrives late.
     */
    public function settle(SubmissionInterface $submission): void;

    /**
     * The payment ended without money: what was held is free again.
     */
    public function release(SubmissionInterface $submission): void;

    /**
     * What it pays of the submission, held or settled, in minor units.
     */
    public function paid(SubmissionInterface $submission): int;

    /**
     * After a refund of more than was paid online.
     *
     * @param int    $minor never more than it paid
     * @param string $key   the same key again gives nothing back
     */
    public function giveBack(SubmissionInterface $submission, int $minor, string $key): void;
}
