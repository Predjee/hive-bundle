<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

/**
 * @internal
 */
interface ReturnMailerInterface
{
    /**
     * @param string               $mail    the name of its template
     * @param string|null          $email   null for the address the site sends its mails from
     * @param array<string, mixed> $context with a `path` on the site
     */
    public function send(string $mail, ?string $email, string $locale, array $context): void;
}
