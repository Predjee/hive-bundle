<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * What the editor narrowed the invoice list to: the filters `filter[form][]=<uuid>` and
 * `filter[issuedAt][from|to]=Y-m-d`, the search, and the kinds and statuses of the view chip (`in()`).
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
    public static function fromQuery(array $filter, string $search, array $deniedForms, SiteClock $clock): self
    {
        $period = \is_array($filter['issuedAt'] ?? null) ? $filter['issuedAt'] : [];

        return new self(
            forms: self::values($filter['form'] ?? null),
            issued: new IssuedBetween(self::edge($period['from'] ?? null, $clock->startOf(...)), self::edge($period['to'] ?? null, $clock->endOf(...))),
            search: trim($search) === '' ? null : trim($search),
            deniedForms: $deniedForms,
        );
    }

    public function in(InvoiceListView $view): self
    {
        return new self($view->kinds(), $view->statuses(), $this->forms, $this->issued, $this->search, $this->deniedForms);
    }

    /**
     * @return list<string>
     */
    private static function values(mixed $value): array
    {
        $values = \is_array($value) ? $value : explode(',', \is_string($value) ? $value : '');

        return array_values(array_filter(array_map(static fn (mixed $one): string => \is_string($one) ? trim($one) : '', $values), static fn (string $one): bool => $one !== ''));
    }

    /**
     * @param \Closure(string): \DateTimeImmutable $moment
     */
    private static function edge(mixed $day, \Closure $moment): ?\DateTimeImmutable
    {
        try {
            return \is_string($day) ? $moment(substr($day, 0, 10)) : null;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
