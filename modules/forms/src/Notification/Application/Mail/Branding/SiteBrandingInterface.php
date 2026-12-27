<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Branding;

/**
 * The look of the site's mails, for a mail of your own that is about no form: pass it to the template as `branding`.
 *
 * @api
 *
 * @use-only
 */
interface SiteBrandingInterface
{
    /**
     * @param string|null $origin scheme and host the mail links to, e.g. "https://example.com"; needed for relative logo URLs
     */
    public function ofSite(?string $origin, string $locale): ResolvedMailBranding;
}
