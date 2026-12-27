<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;

/**
 * Throw it from `FormSettingsSectionInterface::write()` to answer with a readable 422. The optional step id, step field
 * id and row field position let the visual builder point the editor to it.
 *
 * @api
 */
final class InvalidFormDefinition extends \InvalidArgumentException implements RejectedInputInterface
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly ?FormLocation $location = null,
        public readonly ?string $property = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * The message is a translation key in the `admin` domain.
     */
    public static function forSetting(string $property, string $messageKey): self
    {
        return new self($messageKey, property: $property);
    }

    /**
     * A location already known is kept.
     */
    public function at(string $stepId, ?string $fieldId = null, ?int $row = null): self
    {
        if ($this->location !== null) {
            return $this;
        }

        return new self($this->getMessage(), $this->getCode(), $this->getPrevious(), new FormLocation($stepId, $fieldId, $row), $this->property);
    }

    /**
     * @return array{step: string, field: string|null, row: int|null}|null
     */
    public function location(): ?array
    {
        return $this->location?->toArray();
    }

    /**
     * A setting's message is a translation key; a problem in the steps reads as it is.
     */
    #[\Override]
    public function errors(): array
    {
        return [new InputError($this->property ?? '', $this->getMessage(), location: $this->location?->toArray() ?? [])];
    }
}
