<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;

/**
 * What the editor narrowed the invoice list to. Sulu sends `filter[kind]=invoice,credit_note`,
 * `filter[status]=open,overdue`, `filter[form]=<uuid>,…` and `filter[issuedAt][from|to]=Y-m-d`.
 *
 * @internal
 */
final readonly class InvoiceListCriteria
{
    /**
     * @param list<InvoiceType>       $kinds
     * @param list<InvoiceListStatus> $statuses
     * @param list<string>            $forms       form uuids; empty does not restrict
     * @param list<string>            $deniedForms forms whose submissions the editor may not see
     */
    public function __construct(
        public array $kinds = [],
        public array $statuses = [],
        public array $forms = [],
        public IssuedBetween $issued = new IssuedBetween(),
        public ?string $search = null,
        public array $deniedForms = [],
    ) {
    }

    /**
     * @param array<mixed> $filter
     * @param list<string> $deniedForms
     */
    public static function fromQuery(array $filter, string $search, array $deniedForms): self
    {
        $period = \is_array($filter['issuedAt'] ?? null) ? $filter['issuedAt'] : [];

        return new self(
            array_values(array_filter(array_map(InvoiceType::tryFrom(...), self::values($filter['kind'] ?? null)))),
            array_values(array_filter(array_map(InvoiceListStatus::tryFrom(...), self::values($filter['status'] ?? null)))),
            self::values($filter['form'] ?? null),
            new IssuedBetween(self::day($period['from'] ?? null), self::day($period['to'] ?? null)?->modify('+1 day')),
            trim($search) === '' ? null : trim($search),
            $deniedForms,
        );
    }

    /**
     * @return list<string>
     */
    private static function values(mixed $value): array
    {
        $values = \is_array($value) ? $value : explode(',', \is_string($value) ? $value : '');

        return array_values(array_filter(array_map(static fn (mixed $one): string => \is_string($one) ? trim($one) : '', $values), static fn (string $one): bool => $one !== ''));
    }

    private static function day(mixed $value): ?\DateTimeImmutable
    {
        if (! \is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}/', $value) !== 1) {
            return null;
        }

        return new \DateTimeImmutable(substr($value, 0, 10) . ' 00:00:00');
    }
}
