<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * @internal
 */
final readonly class CopyFormInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'yiggle_hive.validation.form_title', normalizer: 'trim')]
        public string $title = '',
    ) {
    }
}
