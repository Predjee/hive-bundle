<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Answers a visitor finds filled in and can change, such as the address of who is logged in. Asked only while the page is for one visitor
 * and never kept in a cache. What a link fills in goes first. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface SuggestedAnswersInterface
{
    public const string TAG = 'yiggle_hive.suggested_answers';

    /**
     * @return array<string, array<string, mixed>> answers by step uuid and field name, as a submission holds them
     */
    public function suggest(FormInterface $form): array;
}
