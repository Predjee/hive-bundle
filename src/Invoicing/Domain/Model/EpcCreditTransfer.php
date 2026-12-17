<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;
use Yiggle\Hive\Ordering\Domain\Shop\Mod97;

/**
 * The text of an EPC QR code (EPC069-12, version 002): a SEPA credit transfer a banking app fills in from a scan.
 * It exists only for an amount in euro to an IBAN in a SEPA country, the one case the standard covers.
 *
 * @internal
 */
final readonly class EpcCreditTransfer
{
    private const string CURRENCY = 'EUR';

    private const int MAX_AMOUNT_MINOR = 99_999_999_999;

    private const int MAX_NAME_LENGTH = 70;

    private const int MAX_TEXT_LENGTH = 140;

    private function __construct(
        private ?string $bic,
        private string $name,
        private string $iban,
        private int $amountMinor,
        private string $reference,
    ) {
    }

    public static function forInvoice(InvoiceInterface $invoice): ?self
    {
        $seller = $invoice->getSeller();
        $iban = self::compact($seller['iban'] ?? '');
        $name = trim($seller['companyName'] ?? '');
        $reference = $invoice->getPaymentReference();
        $amountMinor = $invoice->getAmountDueMinor();

        if ($invoice->getCurrency() !== self::CURRENCY
            || $iban === ''
            || ! \in_array(substr($iban, 0, 2), BankAccount::SEPA_COUNTRIES, true)
            || $name === ''
            || $reference === null
            || $amountMinor <= 0
            || $amountMinor > self::MAX_AMOUNT_MINOR
        ) {
            return null;
        }

        $bic = $seller['bic'] ?? null;

        return new self($bic === null ? null : self::compact($bic), $name, $iban, $amountMinor, trim($reference));
    }

    public function payload(): string
    {
        $creditorReference = self::compact($this->reference);
        $structured = self::isCreditorReference($creditorReference);

        return implode("\n", [
            'BCD',
            '002',
            '1',
            'SCT',
            $this->bic ?? '',
            mb_substr($this->name, 0, self::MAX_NAME_LENGTH),
            $this->iban,
            \sprintf('%s%d.%02d', self::CURRENCY, intdiv($this->amountMinor, 100), $this->amountMinor % 100),
            '',
            $structured ? $creditorReference : '',
            $structured ? '' : mb_substr($this->reference, 0, self::MAX_TEXT_LENGTH),
        ]);
    }

    /**
     * Only an ISO 11649 reference may go into the structured field; banks reject anything else there.
     */
    private static function isCreditorReference(string $reference): bool
    {
        return preg_match('/^RF\d{2}[A-Z0-9]{1,21}$/D', $reference) === 1
            && Mod97::of(substr($reference, 4) . substr($reference, 0, 4)) === 1;
    }

    private static function compact(string $value): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $value));
    }
}
