<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * @internal
 */
final readonly class BulkOperations
{
    /**
     * @var array<string, BulkOperationInterface>
     */
    private array $operations;

    /**
     * @param iterable<string, BulkOperationInterface> $operations
     */
    public function __construct(
        #[AutowireIterator(BulkOperationInterface::class, defaultIndexMethod: 'key')]
        iterable $operations,
    ) {
        $this->operations = iterator_to_array($operations);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function get(string $key): BulkOperationInterface
    {
        return $this->operations[$key] ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_action');
    }

    /**
     * @return array<string, BulkOperationInterface> by key
     */
    public function all(): array
    {
        return array_filter($this->operations, static fn (BulkOperationInterface $operation): bool => ! $operation instanceof OptionalBulkOperationInterface || $operation->isOffered());
    }
}
