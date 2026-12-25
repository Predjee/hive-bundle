<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

/**
 * What another system did with an order.
 *
 * @api
 */
final readonly class OrderReply
{
    public const int MAX_REFERENCE_LENGTH = 255;

    public const int MAX_URL_LENGTH = 2000;

    private function __construct(
        public ?string $reference,
        public ?string $url = null,
    ) {
    }

    /**
     * @param string      $reference what the system calls the order; editors see it
     * @param string|null $url       where editors open it there
     */
    public static function taken(string $reference, ?string $url = null): self
    {
        if (trim($reference) === '' || mb_strlen($reference) > self::MAX_REFERENCE_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('A reference has 1 to %d characters.', self::MAX_REFERENCE_LENGTH));
        }
        if ($url !== null && (\strlen($url) > self::MAX_URL_LENGTH || preg_match('~^https?://[^\s/]+~i', $url) !== 1)) {
            throw new \InvalidArgumentException('The address of an order starts with https:// or http://.');
        }

        return new self($reference, $url);
    }

    /**
     * The system has nothing to do with this order, such as a course while it only sells goods. It is not told again.
     */
    public static function notForUs(): self
    {
        return new self(null);
    }
}
