<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

/**
 * What a page of the account shows.
 *
 * @api
 */
final readonly class AccountPage
{
    /**
     * @param string               $template draws its own heading, and gets `customer` beside what is in the view
     * @param array<string, mixed> $view
     */
    public function __construct(
        public string $template,
        public array $view,
    ) {
    }
}
