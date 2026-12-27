<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

/**
 * Which price on a page the browser asks the visitor's own of.
 *
 * @internal
 */
final readonly class PriceQuestion
{
    private const string PATTERN = '~^([0-9a-f-]{36})\|([0-9a-f-]{36})?\|(page|card)$~D';

    public function __construct(
        public string $productId,
        public ?string $variantId,
        public bool $page,
    ) {
    }

    public static function read(mixed $key): ?self
    {
        return \is_string($key) && preg_match(self::PATTERN, $key, $parts) === 1 ? new self($parts[1], $parts[2] === '' ? null : $parts[2], $parts[3] === 'page') : null;
    }

    public function key(): string
    {
        return implode('|', [$this->productId, $this->variantId ?? '', $this->page ? 'page' : 'card']);
    }
}
