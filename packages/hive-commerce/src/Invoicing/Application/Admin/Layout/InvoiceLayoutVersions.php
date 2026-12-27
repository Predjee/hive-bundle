<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * The saved versions of the installation's layout, to look at only: a version is never changed or removed.
 *
 * @internal
 */
final readonly class InvoiceLayoutVersions
{
    public function __construct(
        private InvoiceLayoutRepositoryInterface $layouts,
        private InvoiceRepositoryInterface $invoices,
        private EditorsInterface $editors,
    ) {
    }

    /**
     * `houseStyleOnly` marks a version an invoice added because the house style changed, with the layout of the one
     * before.
     *
     * @return list<array{id: string, number: int, savedAt: string, savedBy: ?string, houseStyleOnly: bool, invoices: int, current: bool}> newest first
     */
    public function list(): array
    {
        $layout = $this->layouts->findDefault();
        if (! $layout instanceof InvoiceLayout) {
            return [];
        }

        $versions = $this->layouts->versionsOf($layout);
        $names = $this->editors->namesOf(array_values(array_unique(array_filter(
            array_map(static fn (InvoiceLayoutVersion $version): ?int => $version->getCreatedBy(), $versions),
            is_int(...),
        ))));
        $counts = $this->invoices->countPerLayoutVersion();
        $currentId = $layout->getCurrentVersion()?->getId();

        return array_map(
            static fn (InvoiceLayoutVersion $version, int $index): array => self::row($version, $versions[$index + 1] ?? null, $names, $counts, $currentId),
            $versions,
            array_keys($versions),
        );
    }

    /**
     * @param array<int, string> $names
     * @param array<string, int> $counts
     *
     * @return array{id: string, number: int, savedAt: string, savedBy: ?string, houseStyleOnly: bool, invoices: int, current: bool}
     */
    private static function row(InvoiceLayoutVersion $version, ?InvoiceLayoutVersion $previous, array $names, array $counts, ?string $currentId): array
    {
        return [
            'id' => $version->getId(),
            'number' => $version->getNumber(),
            'savedAt' => $version->getCreatedAt()->format(\DATE_ATOM),
            'savedBy' => $version->getCreatedBy() === null ? null : $names[$version->getCreatedBy()] ?? null,
            'houseStyleOnly' => $version->tookOnlyAHouseStyle($previous),
            'invoices' => $counts[$version->getId()] ?? 0,
            'current' => $version->getId() === $currentId,
        ];
    }

    public function find(string $id): ?InvoiceLayoutVersion
    {
        $layout = $this->layouts->findDefault();

        return $layout instanceof InvoiceLayout ? $this->layouts->findVersion($layout, $id) : null;
    }
}
