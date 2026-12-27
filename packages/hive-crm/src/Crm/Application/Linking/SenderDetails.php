<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Crm\Application\Organisations\OrganisationsInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission says about its sender beside their name: the organisation they are of and whether they may be mailed.
 *
 * @internal
 */
final readonly class SenderDetails
{
    public function __construct(
        private OrganisationOfSender $organisation,
        private OrganisationsInterface $organisations,
        private ConsentOfSender $consent,
    ) {
    }

    public function keep(SubmissionInterface $submission, Person $person): void
    {
        $organisation = $this->organisation->of($submission);
        $organisation === null || $this->organisations->join($person, $organisation);
        $this->consent->keep($submission, $person);
    }
}
