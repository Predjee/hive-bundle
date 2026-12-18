<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Branding;

/**
 * @internal
 */
final readonly class ResolvedMailBranding
{
    public function __construct(
        /**
         * @var array<string, string|int> by the names of BrandMailTheme
         */
        public array $theme,
        public ?string $logoUrl,
        public ?string $footerText,
        public string $htmlTemplate,
        public string $textTemplate,
    ) {
    }
}
