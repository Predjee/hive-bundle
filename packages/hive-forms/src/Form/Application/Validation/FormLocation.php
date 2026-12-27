<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

/**
 * Where in the form a problem lies, so the visual builder can point the editor to it: a step, a field in it, and a
 * row field of a repeating group by its position.
 *
 * @api
 */
final readonly class FormLocation
{
    public function __construct(
        public string $step,
        public ?string $field = null,
        public ?int $row = null,
    ) {
    }

    /**
     * Null without a step: a step not saved yet has no id to point to.
     */
    public static function of(?string $step, ?string $field = null, ?int $row = null): ?self
    {
        return $step === null ? null : new self($step, $field, $row);
    }

    /**
     * @return array{step: string, field: string|null, row: int|null}
     */
    public function toArray(): array
    {
        return [
            'step' => $this->step,
            'field' => $this->field,
            'row' => $this->row,
        ];
    }
}
