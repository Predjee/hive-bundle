<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Such as replacing a typed discount code by the discount it gave.
 *
 * @internal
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
