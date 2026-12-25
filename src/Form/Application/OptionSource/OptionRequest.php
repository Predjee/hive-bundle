<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * For whom options are read: the language of the form and the form itself, null while it is not saved yet.
 *
 * @api
 */
final readonly class OptionRequest
{
    public function __construct(
        public string $locale,
        public ?FormInterface $form = null,
    ) {
    }
}
