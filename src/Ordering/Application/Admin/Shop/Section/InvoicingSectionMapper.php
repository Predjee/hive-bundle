<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop\Section;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsInput;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSectionMapperInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Shop\ElectronicAddress;
use Yiggle\Hive\Ordering\Domain\Shop\InvoiceNumberFormat;

/**
 * The invoice email, the electronic address and the number format.
 *
 * @internal
 */
#[AsTaggedItem(priority: 10)]
final readonly class InvoicingSectionMapper implements ShopSettingsSectionMapperInterface
{
    #[\Override]
    public function apply(ShopSettings $settings, ShopSettingsInput $input): void
    {
        $invoicing = $settings->invoicing();
        if ($input->has('invoiceEmail')) {
            $invoicing = $invoicing->withInvoiceEmail(self::email($input));
        }
        if ($input->has('electronicAddress')) {
            $invoicing = $invoicing->withElectronicAddress(self::electronicAddress($input));
        }
        $settings->changeInvoicing($invoicing->withNumberFormat(self::numberFormat($invoicing->numberFormat(), $input)));
    }

    #[\Override]
    public function read(ShopSettings $settings): array
    {
        $invoicing = $settings->invoicing();
        $format = $invoicing->numberFormat();

        return [
            'invoiceEmail' => $invoicing->invoiceEmail(),
            'electronicAddress' => $invoicing->givenElectronicAddress()?->toString(),
            'invoicePrefix' => $format->prefix,
            'invoiceNumberWithYear' => $format->withYear,
            'invoiceNumberDigits' => $format->digits,
        ];
    }

    private static function email(ShopSettingsInput $input): ?string
    {
        $email = $input->text('invoiceEmail', 180);
        if ($email !== null && filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
            throw ShopSettingsInput::invalid('invoiceEmail', 'invoice_email');
        }

        return $email;
    }

    private static function electronicAddress(ShopSettingsInput $input): ?ElectronicAddress
    {
        $given = $input->text('electronicAddress', ElectronicAddress::MAX_LENGTH * 2);
        $address = $given === null ? null : ElectronicAddress::tryFrom($given);
        if ($given !== null && $address === null) {
            throw ShopSettingsInput::invalid('electronicAddress', 'electronic_address');
        }

        return $address;
    }

    private static function numberFormat(InvoiceNumberFormat $current, ShopSettingsInput $input): InvoiceNumberFormat
    {
        $prefix = $input->has('invoicePrefix') ? ($input->text('invoicePrefix', InvoiceNumberFormat::MAX_PREFIX_LENGTH) ?? '') : $current->prefix;
        $withYear = $input->has('invoiceNumberWithYear') ? $input->value('invoiceNumberWithYear') === true : $current->withYear;
        $digits = $input->has('invoiceNumberDigits') ? $input->integer('invoiceNumberDigits') : $current->digits;
        if ($digits === null || $digits < InvoiceNumberFormat::MIN_DIGITS || $digits > InvoiceNumberFormat::MAX_DIGITS) {
            throw ShopSettingsInput::invalid('invoiceNumberDigits', 'invoice_number_digits');
        }

        try {
            return new InvoiceNumberFormat($prefix, $withYear, $digits);
        } catch (\InvalidArgumentException) {
            throw ShopSettingsInput::invalid('invoicePrefix', 'invoice_prefix');
        }
    }
}
