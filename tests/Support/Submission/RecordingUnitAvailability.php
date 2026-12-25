<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Submission;

use Yiggle\Hive\Submission\Application\Availability\ReleasesUnitsInterface;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * An availability that counts units, for items whose reference starts with `sku:`.
 */
final class RecordingUnitAvailability implements ReleasesUnitsInterface
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    #[\Override]
    public function supports(ItemReference $item): bool
    {
        return str_starts_with($item->value, 'sku:');
    }

    #[\Override]
    public function left(ItemReference $item): ?int
    {
        return null;
    }

    #[\Override]
    public function reserve(ItemReference $item, int $quantity, string $submissionUuid, \DateTimeImmutable $until): void
    {
        $this->calls[] = \sprintf('reserve %s %d', $item->value, $quantity);
    }

    #[\Override]
    public function confirm(string $submissionUuid): void
    {
        $this->calls[] = 'confirm ' . $submissionUuid;
    }

    #[\Override]
    public function release(string $submissionUuid): void
    {
        $this->calls[] = 'release ' . $submissionUuid;
    }

    #[\Override]
    public function releaseUnits(ItemReference $item, int $quantity, string $submissionUuid): void
    {
        $this->calls[] = \sprintf('release %s %d of %s', $item->value, $quantity, $submissionUuid);
    }
}
