<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * For whom options are read: the language of the form, the form itself, null while it is not saved yet, and for a source
 * that {@see FollowsAnswersInterface} the visitor's answers in the steps so far.
 *
 * @api
 */
final readonly class OptionRequest
{
    /**
     * @param array<string, mixed>|null $answers per step uuid; null when nobody is filling the form in
     */
    public function __construct(
        public string $locale,
        public ?FormInterface $form = null,
        public ?array $answers = null,
    ) {
    }
}
