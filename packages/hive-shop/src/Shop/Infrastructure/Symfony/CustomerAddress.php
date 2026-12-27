<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

/**
 * Where a mail of the shop goes, and the site and language it comes from.
 *
 * @internal
 */
final readonly class CustomerAddress
{
    /**
     * @param string $site scheme and host
     * @param string|null $withdrawUrl where they stop these mails, of a mail they did not ask for
     */
    public function __construct(
        public string $email,
        public string $site,
        public string $locale,
        public ?string $withdrawUrl = null,
    ) {
    }
}
