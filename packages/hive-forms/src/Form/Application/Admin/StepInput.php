<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * @internal
 */
final readonly class StepInput
{
    /**
     * @param StepFieldInput[] $fields
     */
    public function __construct(
        #[Assert\Uuid]
        public ?string $id = null,
        public string $type = 'step',
        #[Assert\NotBlank(message: 'yiggle_hive.validation.step_title', normalizer: 'trim')]
        public string $title = '',
        public string $stepInstruction = '',
        #[Assert\Valid]
        public array $fields = [],
        /**
         * @var array<string, mixed>|null
         */
        public ?array $conditions = null,
    ) {
    }
}
