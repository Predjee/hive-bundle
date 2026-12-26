<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Business;

use Symfony\Contracts\Service\ResetInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Time\ServerTimeZone;
use Yiggle\Hive\Shared\Application\Time\SiteTimeZoneInterface;

/**
 * As chosen in the business settings, and remembered for the request: an export asks for it on every row.
 *
 * @internal
 */
final class BusinessTimeZone implements SiteTimeZoneInterface, ResetInterface
{
    private ?\DateTimeZone $timeZone = null;

    public function __construct(
        private readonly ShopSettingsRepositoryInterface $settings,
    ) {
    }

    #[\Override]
    public function timeZone(): \DateTimeZone
    {
        return $this->timeZone ??= $this->settings->find()?->getTimeZone() ?? new ServerTimeZone()->timeZone();
    }

    #[\Override]
    public function reset(): void
    {
        $this->timeZone = null;
    }
}
