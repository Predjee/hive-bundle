<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * @internal
 */
final readonly class InvoiceLayoutViolation
{
    public const string DEFINITION = 'yiggle_hive.commerce.invoice_layout.errors.definition';

    public const string BODY_MODE = 'yiggle_hive.commerce.invoice_layout.errors.body_mode';

    public const string FONT = 'yiggle_hive.commerce.invoice_layout.errors.font';

    public const string ACCENT_COLOR = 'yiggle_hive.commerce.invoice_layout.errors.accent_color';

    public const string TEXT = 'yiggle_hive.commerce.invoice_layout.errors.text';

    public const string LOGO = 'yiggle_hive.commerce.invoice_layout.errors.logo';

    public const string UNKNOWN_BLOCK = 'yiggle_hive.commerce.invoice_layout.errors.unknown_block';

    public const string ZONE_NOT_ALLOWED = 'yiggle_hive.commerce.invoice_layout.errors.zone_not_allowed';

    public const string REQUIRED_MISSING = 'yiggle_hive.commerce.invoice_layout.errors.required_missing';

    public const string REQUIRED_TWICE = 'yiggle_hive.commerce.invoice_layout.errors.required_twice';

    public const string SETTING = 'yiggle_hive.commerce.invoice_layout.errors.setting';

    /**
     * @param string $path    where in the definition, e.g. `zones.body.0.settings.size`
     * @param string $message translation key, domain `admin`
     */
    public function __construct(
        public string $path,
        public string $message,
    ) {
    }
}
