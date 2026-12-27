<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

/**
 * @internal
 */
interface ReviewMailerInterface
{
    /**
     * @param list<string> $products their names
     */
    public function ask(string $email, array $products, string $site, string $locale, string $path, string $withdrawUrl): void;
}
