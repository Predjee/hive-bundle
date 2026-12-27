<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Consent;

/**
 * What somebody agreed to get by mail.
 *
 * @api
 */
final readonly class Mailing
{
    /**
     * @param string      $words as they were asked
     * @param string|null $url   where they withdraw it; null on a site without that page
     */
    public function __construct(
        public string $words,
        public ?string $url,
    ) {
    }
}
