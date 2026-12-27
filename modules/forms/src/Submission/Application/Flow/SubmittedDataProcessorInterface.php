<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Changes or refuses the answers just before they are stored, such as replacing a typed discount code by the discount it
 * gave. Throw {@see SubmittedDataRejected} to refuse them. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface SubmittedDataProcessorInterface
{
    /**
     * @param array<string, array<string, mixed>> $submittedData answers per step uuid
     * @return array<string, array<string, mixed>>
     */
    public function process(FormInterface $form, array $submittedData): array;
}
