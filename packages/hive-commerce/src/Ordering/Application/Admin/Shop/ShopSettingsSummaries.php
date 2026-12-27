<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * @internal
 */
final readonly class ShopSettingsSummaries
{
    public const string BUSINESS = 'business';

    public const string TAX = 'tax';

    public const string INVOICES = 'invoices';

    public const array SECTIONS = [self::BUSINESS, self::TAX, self::INVOICES];

    private const string KEY = 'yiggle_hive.commerce.shop_settings.';

    public function __construct(
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.enabled')]
        private bool $invoices,
        private ?OrderDocumentsInterface $documents = null,
    ) {
    }

    /**
     * @return array<string, SettingsSummary> by section
     */
    public function of(ShopSettings $settings, string $locale): array
    {
        $seller = implode(', ', array_filter(
            [trim($settings->business()->companyName() ?? ''), trim($settings->business()->city() ?? '')],
            static fn (string $part): bool => $part !== '',
        ));
        $summaries = [
            self::BUSINESS => new SettingsSummary(self::KEY . 'business.summary', [
                'missing' => $this->invoices ? \count(self::missingDetails($settings)) : 0,
                'filled' => $seller === '' ? 'no' : 'yes',
                'seller' => $seller,
            ]),
            self::TAX => new SettingsSummary(self::KEY . 'tax.summary', [
                'charges' => $settings->tax()->chargesTax() ? 'yes' : 'no',
                'country' => \Locale::getDisplayRegion('-' . $settings->business()->country(), $locale),
            ]),
        ];
        if ($this->invoices) {
            $summaries[self::INVOICES] = new SettingsSummary(self::KEY . 'invoices.summary', [
                'number' => $this->nextNumber($settings),
            ]);
        }

        return $summaries;
    }

    private function nextNumber(ShopSettings $settings): string
    {
        $format = $settings->invoicing()->numberFormat();
        $today = $this->clock->today();

        return $format->format($this->documents?->nextInvoiceSequence($format->withYear ? (int) $today->format('Y') : null) ?? 1, $today);
    }

    /**
     * A VAT number only while the seller charges VAT.
     *
     * @return list<string> setting names
     */
    public static function missingDetails(ShopSettings $settings): array
    {
        $values = $settings->values();
        $required = ['companyName', 'address', 'postalCode', 'city', 'bankAccount', 'invoiceEmail'];
        if ($settings->tax()->chargesTax()) {
            $required[] = 'taxNumber';
        }

        return array_values(array_filter($required, static fn (string $setting): bool => $values[$setting] === null));
    }
}
