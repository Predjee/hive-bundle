<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * @internal
 */
final readonly class CatalogFormats
{
    /**
     * @var array<string, CatalogFormatInterface>
     */
    private array $formats;

    /**
     * @param iterable<string, CatalogFormatInterface> $formats
     */
    public function __construct(
        #[AutowireIterator(CatalogFormatInterface::class, defaultIndexMethod: 'key')]
        iterable $formats,
    ) {
        $this->formats = iterator_to_array($formats);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function get(string $key): CatalogFormatInterface
    {
        return $this->formats[strtolower($key)] ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.transfer.error.format', [
            '{formats}' => implode(', ', array_keys($this->formats)),
        ]);
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->formats);
    }
}
