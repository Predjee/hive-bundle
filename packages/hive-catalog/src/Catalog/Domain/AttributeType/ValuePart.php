<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * One stored part of a value. A value of one part has the part `''`.
 *
 * @api
 */
final readonly class ValuePart
{
    public const string SINGLE = '';

    private function __construct(
        public string $name,
        public StorageKind $kind,
    ) {
    }

    public static function single(StorageKind $kind): self
    {
        return new self(self::SINGLE, $kind);
    }

    public static function named(string $name, StorageKind $kind): self
    {
        if (preg_match('/^[a-z][a-z0-9_]{0,29}$/D', $name) !== 1) {
            throw new \InvalidArgumentException(\sprintf('A value part is named in lowercase letters, digits and "_", at most 30; "%s" is not.', $name));
        }

        return new self($name, $kind);
    }
}
