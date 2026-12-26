<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Shows something of your own with a submission in the admin, such as what another system knows about it, with buttons beside it.
 * Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface SubmissionSectionsInterface
{
    /**
     * @return list<SubmissionDetailSection> placed in the pane by their type, after the bundle's own sections of that type
     */
    public function sections(SubmissionInterface $submission, string $locale): array;
}
