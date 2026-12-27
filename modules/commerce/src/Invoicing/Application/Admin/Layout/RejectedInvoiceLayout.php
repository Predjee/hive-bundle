<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Shared\Application\Admin\Input\InputError;
use Yiggle\Hive\Shared\Application\Admin\Input\RejectedInputInterface;

/**
 * A layout the editor sent that the model refuses, every reason at its place in the submitted `definition`.
 *
 * @internal
 */
final class RejectedInvoiceLayout extends \InvalidArgumentException implements RejectedInputInterface
{
    public const string PROPERTY = 'definition';

    private function __construct(
        private readonly InvalidInvoiceLayout $invalid,
    ) {
        parent::__construct($invalid->getMessage(), 0, $invalid);
    }

    public static function of(InvalidInvoiceLayout $invalid): self
    {
        return new self($invalid);
    }

    #[\Override]
    public function errors(): array
    {
        return array_map(
            static fn (InvoiceLayoutViolation $violation): InputError => new InputError(self::PROPERTY . '.' . $violation->path, $violation->message),
            $this->invalid->violations,
        );
    }
}
