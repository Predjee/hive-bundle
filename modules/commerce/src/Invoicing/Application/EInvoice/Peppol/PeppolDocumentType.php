<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Peppol;

use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\PeppolBisUblWriter;

/**
 * A receiver registers for invoices and credit notes separately, so the lookup asks for the one being sent.
 *
 * @api
 */
enum PeppolDocumentType: string
{
    case Invoice = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2::Invoice';
    case CreditNote = 'urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2::CreditNote';

    public const string SCHEME = 'busdox-docid-qns';

    /**
     * The document type identifier as the SMP publishes it, without its scheme.
     */
    public function identifier(): string
    {
        return $this->value . '##' . PeppolBisUblWriter::CUSTOMIZATION_ID . '::2.1';
    }
}
