<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Http;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoicePreviewSource;

/**
 * The layout is a shop setting, but a preview on the latest invoice shows a customer's invoice: that takes the right to
 * see invoices as well.
 *
 * @internal
 */
final class InvoicePreviewAccess
{
    private function __construct()
    {
    }

    public static function check(SecurityCheckerInterface $securityChecker, InvoicePreviewSource $source): void
    {
        if ($source === InvoicePreviewSource::Latest) {
            $securityChecker->checkPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        }
    }
}
