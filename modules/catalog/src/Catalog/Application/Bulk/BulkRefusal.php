<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

/**
 * One product does not take the change; the job lists it with this reason and goes on with the next.
 *
 * @api
 */
final class BulkRefusal extends \RuntimeException
{
    /**
     * @param array<string, string|int> $parameters
     */
    private function __construct(
        public readonly string $translationKey,
        public readonly array $parameters,
    ) {
        parent::__construct($translationKey);
    }

    /**
     * @param string                    $translationKey domain `admin`, EN and NL
     * @param array<string, string|int> $parameters
     */
    public static function because(string $translationKey, array $parameters = []): self
    {
        return new self($translationKey, $parameters);
    }
}
