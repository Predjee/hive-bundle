<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FieldFormsInterface;

/**
 * Finds the form a field belongs to, as a field does not know it.
 *
 * @internal
 */
final readonly class OptionRequests
{
    public function __construct(
        private FieldFormsInterface $forms,
        private FormLocale $locale,
        private VisitorAnswersInterface $answers,
    ) {
    }

    /**
     * @param array<string, mixed>|null $answers the answers to read the options for, else what the visitor saved
     */
    public function of(Field $field, ?FormInterface $form, bool $withAnswers, ?array $answers = null): OptionRequest
    {
        $form ??= $this->forms->formOf($field->getUuid());

        return new OptionRequest($this->locale->of($form), $form, $withAnswers && $form !== null ? $answers ?? $this->answers->of($form) : null);
    }
}
