<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * @internal
 */
final class OccasionNotChanged extends \DomainException implements RefusedChangeInterface
{
    private const string REASON = 'yiggle_hive.tickets.event.error.';

    private string $name = '';

    public static function because(string $reason, string $name = ''): self
    {
        $refusal = new self(self::REASON . $reason);
        $refusal->name = $name;

        return $refusal;
    }

    #[\Override]
    public function property(): string
    {
        return '';
    }

    #[\Override]
    public function parameters(): array
    {
        return [
            '{name}' => $this->name,
        ];
    }
}
