<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Ubl;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoicePayment;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoicePaymentAccount;

/**
 * Writes an e-invoice as Peppol BIS Billing 3.0 UBL: an `Invoice`, or a `CreditNote` that names the invoice it
 * corrects, with the PDF copy inside.
 *
 * @internal
 */
final readonly class PeppolBisUblWriter
{
    public const string CUSTOMIZATION_ID = 'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0';

    public const string PROFILE_ID = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';

    public const string MIME_TYPE = 'application/xml';

    private const string COMMERCIAL_INVOICE = '380';

    private const string CREDIT_NOTE = '381';

    public function __construct(
        private UblPartyWriter $parties,
        private UblLinesWriter $lines,
    ) {
    }

    public function write(EInvoiceDocument $document): string
    {
        $header = $document->header;
        $ubl = new UblDocument($header->isCreditNote() ? 'CreditNote' : 'Invoice', $header->currency);
        $this->header($ubl, $document);
        $this->parties->write($ubl, 'AccountingSupplierParty', $document->seller, $document->lines->namesVatNumbers());
        $this->parties->write($ubl, 'AccountingCustomerParty', $document->buyer, $document->lines->namesVatNumbers());
        if ($document->lines->shipGoodsWithinEu()) {
            $this->delivery($ubl, $document);
        }
        if ($document->payment?->account !== null) {
            $this->paymentMeans($ubl, $document->payment, $document->payment->account);
        }
        $this->lines->taxTotal($ubl, $document);
        $this->lines->monetaryTotal($ubl, $document);
        $this->lines->lines($ubl, $document);

        return $ubl->xml();
    }

    private function header(UblDocument $ubl, EInvoiceDocument $document): void
    {
        $root = $ubl->root;
        $header = $document->header;
        $ubl->value($root, 'CustomizationID', self::CUSTOMIZATION_ID);
        $ubl->value($root, 'ProfileID', self::PROFILE_ID);
        $ubl->value($root, 'ID', $header->number);
        $ubl->date($root, 'IssueDate', $header->issueDate);
        if ($document->payment !== null) {
            $ubl->date($root, 'DueDate', $document->payment->dueDate);
        }
        $ubl->value($root, $header->isCreditNote() ? 'CreditNoteTypeCode' : 'InvoiceTypeCode', $header->isCreditNote() ? self::CREDIT_NOTE : self::COMMERCIAL_INVOICE);
        $ubl->value($root, 'DocumentCurrencyCode', $header->currency);
        $ubl->optional($root, 'BuyerReference', $header->buyerReference);
        if ($header->creditedInvoiceNumber !== null) {
            $ubl->value($ubl->group($ubl->group($root, 'BillingReference'), 'InvoiceDocumentReference'), 'ID', $header->creditedInvoiceNumber);
        }
        if ($document->copy !== null) {
            $reference = $ubl->group($root, 'AdditionalDocumentReference');
            $ubl->value($reference, 'ID', $header->number);
            $ubl->value($reference, 'DocumentDescription', $document->copy->description);
            $ubl->value($ubl->group($reference, 'Attachment'), 'EmbeddedDocumentBinaryObject', base64_encode($document->copy->content), [
                'mimeCode' => $document->copy->mimeType,
                'filename' => $document->copy->filename,
            ]);
        }
    }

    /**
     * The tax decision sent the goods to another country, the buyer's unless they gave an address elsewhere; the invoice is issued when they are sold.
     */
    private function delivery(UblDocument $ubl, EInvoiceDocument $document): void
    {
        $delivery = $ubl->group($ubl->root, 'Delivery');
        $ubl->date($delivery, 'ActualDeliveryDate', $document->header->issueDate);
        $address = $ubl->group($ubl->group($delivery, 'DeliveryLocation'), 'Address');
        $ubl->value($ubl->group($address, 'Country'), 'IdentificationCode', $document->buyer->deliveryCountry ?? $document->buyer->address->countryCode);
    }

    private function paymentMeans(UblDocument $ubl, EInvoicePayment $payment, EInvoicePaymentAccount $to): void
    {
        $means = $ubl->group($ubl->root, 'PaymentMeans');
        $ubl->value($means, 'PaymentMeansCode', $to->meansCode);
        $ubl->value($means, 'PaymentID', $payment->reference);
        $account = $ubl->group($means, 'PayeeFinancialAccount');
        $ubl->value($account, 'ID', $to->id);
        $ubl->optional($account, 'Name', $to->name);
        if ($to->bic !== null) {
            $ubl->value($ubl->group($account, 'FinancialInstitutionBranch'), 'ID', $to->bic);
        }
    }
}
