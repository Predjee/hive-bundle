<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Peppol;

use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsInput;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSectionMapperInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * Read-only: whether e-invoices go out over Peppol and what the shop still lacks for it, shown with its Peppol ID.
 *
 * @internal
 */
final readonly class PeppolShopStatus implements ShopSettingsSectionMapperInterface
{
    public const string KEY = 'peppol';

    public function __construct(
        private PeppolAccessPoints $accessPoints,
    ) {
    }

    #[\Override]
    public function apply(ShopSettings $settings, ShopSettingsInput $input): void
    {
    }

    /**
     * @return array{peppol: array{enabled: bool, missing: list<string>}}
     */
    #[\Override]
    public function read(ShopSettings $settings): array
    {
        $missing = [];
        if ($settings->electronicAddress() === null) {
            $missing[] = 'electronicAddress';
        }
        if (trim($settings->business()->taxNumber() ?? '') === '') {
            $missing[] = 'taxNumber';
        }

        return [
            self::KEY => [
                'enabled' => $this->accessPoints->isEnabled(),
                'missing' => $missing,
            ],
        ];
    }
}
