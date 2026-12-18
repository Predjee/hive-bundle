<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Countries;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceBuyerView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceLineView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoicePaymentView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceSellerView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceVatRowView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\EpcCreditTransfer;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Application\Tax\TaxRowLabels;
use Yiggle\Hive\Shared\Domain\Tax\TaxBreakdownRow;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * Turns an invoice into the view its blocks render.
 *
 * @internal
 * @phpstan-import-type Line from InvoiceInterface
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type TaxRow from InvoiceInterface
 */
final readonly class InvoiceDocument
{
    private const string DOMAIN = 'yiggle_hive';

    private TaxRowLabels $labels;

    public function __construct(
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
        $this->labels = new TaxRowLabels($translator, $money);
    }

    public function view(InvoiceInterface $invoice, string $locale, InvoiceBodyMode $bodyMode): InvoiceView
    {
        $format = fn (int $cents): string => $this->money->format($cents, $invoice->getCurrency(), $locale);
        $seller = $invoice->getSeller();
        $customer = $invoice->getCustomer();
        $lines = $bodyMode === InvoiceBodyMode::Grouped ? self::grouped($invoice->getLines()) : $invoice->getLines();
        $taxName = self::taxNameOf($invoice->getLines());

        return new InvoiceView(
            locale: $locale,
            defaultLocale: $this->defaultLocale,
            title: $this->trans($invoice->getType() === InvoiceType::CreditNote ? 'credit_note' : 'invoice', [], $locale),
            number: $invoice->getNumber(),
            date: $this->date($invoice->getIssueDate(), $locale),
            creditedNumber: $invoice->getCreditedInvoiceNumber(),
            seller: new InvoiceSellerView(
                companyName: $seller['companyName'],
                address: $seller['address'],
                postalCode: $seller['postalCode'],
                city: $seller['city'],
                countryName: $this->country($seller['country'], $locale),
                taxNumber: $seller['chargesTax'] ? $seller['taxNumber'] : null,
                chamberOfCommerceNumber: $seller['chamberOfCommerceNumber'],
                iban: $seller['iban'],
                email: $seller['email'],
                bic: $seller['bic'] ?? null,
                accountNumber: $seller['accountNumber'] ?? null,
                bankCode: $seller['bankCode'] ?? null,
                bankName: $seller['bankName'] ?? null,
            ),
            buyer: new InvoiceBuyerView(
                name: $customer['name'] ?? null,
                companyName: $customer['companyName'],
                street: $customer['street'] ?? null,
                postalCode: $customer['postalCode'] ?? null,
                city: $customer['city'] ?? null,
                countryName: $customer['country'] === null ? null : $this->country($customer['country'], $locale),
                taxId: $customer['taxId'],
                reference: $customer['reference'] ?? null,
            ),
            lines: array_map(static fn (array $line): InvoiceLineView => new InvoiceLineView(
                label: $line['label'],
                quantity: $line['quantity'],
                unitPrice: $format($line['unitPriceMinor']),
                vatRate: $line['tax'] === null ? '' : TaxDecision::percentageOf($line['tax']['ratePpm']) . '%',
                amount: $format($line['grossMinor']),
            ), $lines),
            subtotal: $format($invoice->getNetMinor()),
            vatRows: array_map(fn (array $row): InvoiceVatRowView => new InvoiceVatRowView(
                label: $this->vatLabel($row, $locale),
                base: $format($row['netMinor']),
                amount: $format($row['taxMinor']),
            ), $invoice->getTaxBreakdown()),
            total: $format($invoice->getTotalMinor()),
            payment: $this->payment($invoice, $locale),
            chargesTax: $seller['chargesTax'],
            reverseCharged: $invoice->isReverseCharged(),
            taxName: $this->taxName($taxName, $locale),
            taxNameInSentence: $this->translator->trans('yiggle_hive.tax.in_sentence.' . $taxName, [], self::DOMAIN, $locale),
            taxNumberLabel: $this->translator->trans('yiggle_hive.tax.number.' . $taxName, [], self::DOMAIN, $locale),
        );
    }

    /**
     * @return InvoicePaymentView|null null when the invoice asks for nothing
     */
    public function payment(InvoiceInterface $invoice, string $locale): ?InvoicePaymentView
    {
        $dueDate = $invoice->getDueDate();
        $reference = $invoice->getPaymentReference();
        if ($invoice->getAmountDueMinor() <= 0 || $dueDate === null || $reference === null) {
            return null;
        }
        $seller = $invoice->getSeller();
        $formattedDueDate = $this->date($dueDate, $locale);

        return new InvoicePaymentView(
            amountDue: $this->money->format($invoice->getAmountDueMinor(), $invoice->getCurrency(), $locale),
            dueDate: $formattedDueDate,
            terms: $this->trans('payment_terms', [
                '%count%' => $invoice->getPaymentTermDays() ?? 0,
                '%date%' => $formattedDueDate,
            ], $locale),
            reference: $reference,
            bankAccount: $this->bankAccount($seller, $locale),
            accountHolder: $seller['companyName'],
            transferCode: EpcCreditTransfer::forInvoice($invoice)?->payload(),
        );
    }

    public function filename(InvoiceInterface $invoice, string $extension): string
    {
        $prefix = $invoice->getType() === InvoiceType::CreditNote ? 'credit-note' : 'invoice';

        return $prefix . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $invoice->getNumber()) . '.' . $extension;
    }

    /**
     * @param TaxRow $row
     */
    private function vatLabel(array $row, string $locale): string
    {
        // A scheme a later release no longer knows is named as a plain rate.
        $scheme = TaxScheme::tryFrom($row['scheme']) ?? TaxScheme::Origin;

        return $this->labels->label(new TaxBreakdownRow($scheme, $row['ratePpm'], TaxJurisdiction::fromCode($row['jurisdiction']), $row['name']), $locale);
    }

    private function taxName(string $name, string $locale): string
    {
        return $this->translator->trans('yiggle_hive.tax.name.' . $name, [], self::DOMAIN, $locale);
    }

    /**
     * Lines with the same label, unit price and tax decision become one with the summed quantity and amount, so the
     * totals stay the same.
     *
     * @param list<Line> $lines
     *
     * @return list<Line>
     */
    private static function grouped(array $lines): array
    {
        $groups = [];
        foreach ($lines as $line) {
            $key = json_encode([$line['label'], $line['unitPriceMinor'], $line['unitPriceIncludesTax'], $line['tax']], \JSON_THROW_ON_ERROR);
            if (! isset($groups[$key])) {
                $groups[$key] = $line;

                continue;
            }
            $groups[$key]['quantity'] += $line['quantity'];
            $groups[$key]['netMinor'] += $line['netMinor'];
            $groups[$key]['taxMinor'] += $line['taxMinor'];
            $groups[$key]['grossMinor'] += $line['grossMinor'];
        }

        return array_values($groups);
    }

    /**
     * One regime decides every line of a sale.
     *
     * @param list<Line> $lines
     */
    private static function taxNameOf(array $lines): string
    {
        foreach ($lines as $line) {
            if ($line['tax'] !== null) {
                return $line['tax']['name'];
            }
        }

        return TaxDecision::TAX;
    }

    private function date(\DateTimeImmutable $day, string $locale): string
    {
        return (string) \IntlDateFormatter::formatObject($day, [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale);
    }

    /**
     * @param Seller $seller
     */
    private function bankAccount(array $seller, string $locale): ?string
    {
        $accountNumber = $seller['accountNumber'] ?? null;
        if ($seller['iban'] === null && $accountNumber === null) {
            return null;
        }
        $parts = [];
        if ($seller['iban'] !== null) {
            $parts[] = $this->trans('iban', [], $locale) . ': ' . $seller['iban'];
        } else {
            $parts[] = $this->trans('account_number', [], $locale) . ': ' . $accountNumber;
            if (($seller['bankCode'] ?? null) !== null) {
                $parts[] = $this->trans('bank_code', [], $locale) . ': ' . $seller['bankCode'];
            }
            if (($seller['bankName'] ?? null) !== null) {
                $parts[] = $seller['bankName'];
            }
        }
        if (($seller['bic'] ?? null) !== null) {
            $parts[] = $this->trans('bic', [], $locale) . ': ' . $seller['bic'];
        }

        return implode(' · ', $parts);
    }

    private function country(string $code, string $locale): string
    {
        return Countries::exists($code) ? Countries::getName($code, $locale) : $code;
    }

    /**
     * @param array<string, string|int> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans('yiggle_hive.commerce.invoice.' . $key, $parameters, self::DOMAIN, $locale);
    }
}
