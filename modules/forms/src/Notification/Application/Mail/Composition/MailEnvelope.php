<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Notification\Application\Mail\Branding\ResolvedMailBranding;

/**
 * Who a mail comes from and how it looks.
 *
 * @internal
 */
final readonly class MailEnvelope
{
    public function __construct(
        public string $fromEmail,
        public string $fromName,
        public ResolvedMailBranding $branding,
    ) {
    }
}
