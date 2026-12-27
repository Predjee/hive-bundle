<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * The key of a catalogue item in another system, kept for a later import.
 *
 * @internal
 */
final class ExternalId
{
    public const int MAX_LENGTH = 255;

    private function __construct()
    {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function normalise(?string $externalId): ?string
    {
        $externalId = trim((string) $externalId);
        if ($externalId === '') {
            return null;
        }
        if (mb_strlen($externalId) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $externalId) === 1) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.invalid_external_id');
        }

        return $externalId;
    }
}
