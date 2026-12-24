<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * Fewer units are on hand than were asked for; nothing was taken.
 *
 * @api
 */
final class NotEnoughStock extends \DomainException
{
    public static function of(string $itemId, int $asked): self
    {
        return new self(\sprintf('Fewer than %d units of %s are on hand.', $asked, $itemId));
    }
}
