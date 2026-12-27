<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Url;

/**
 * The path of one of the bundle's website pages, also where the website routes are not loaded: in a Sulu host
 * `bin/console` boots the admin kernel, and the worker that sends mails runs there.
 *
 * @internal
 */
interface WebsitePathsInterface
{
    /**
     * @param array<string, string> $parameters route placeholders; the rest becomes the query
     */
    public function path(string $route, array $parameters): string;
}
