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
    ) {
    }

    public function of(Field $field, ?FormInterface $form = null): OptionRequest
    {
        $form ??= $this->forms->formOf($field->getUuid());

        return new OptionRequest($this->locale->of($form), $form);
    }
}
