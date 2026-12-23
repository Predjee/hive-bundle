<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * How one part of a value is stored; each kind has its own column in the value table.
 *
 * @api
 */
enum StorageKind: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'datetime';
    case Option = 'option';
    case Reference = 'reference';
    case Structured = 'structured';

    /**
     * Whether search and lists can compare values of this kind.
     */
    public function isComparable(): bool
    {
        return \in_array($this, [self::String, self::Integer, self::Boolean, self::Date, self::DateTime, self::Option], true);
    }
}
