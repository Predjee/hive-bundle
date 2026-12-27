<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

/**
 * A mail to a customer that belongs to no submission.
 *
 * @internal
 */
final readonly class CustomerMail
{
    /**
     * @param string $template name of the templates in `shop/mail`
     * @param string $subject translation key
     * @param array<string, string> $subjectParameters
     * @param array<string, mixed> $context for the templates
     */
    public function __construct(
        public CustomerAddress $to,
        public string $template,
        public string $subject,
        public array $subjectParameters = [],
        public array $context = [],
    ) {
    }
}
