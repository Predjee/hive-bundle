<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Notification;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineContext;
use Yiggle\Hive\Form\Domain\Vat\VatPart;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * A context that reaches every part of the bundle's mail templates, so a snapshot covers all of their markup.
 */
final class MailSnapshotContext
{
    /**
     * @return array<string, mixed>
     */
    public static function formMail(FormInterface $form, object $branding): array
    {
        $vat = new TaxDecision(TaxCategory::Standard, 210000, TaxJurisdiction::country('NL'), TaxScheme::Origin, taxName: 'vat');

        return [
            'hiveForm' => $form,
            'branding' => $branding,
            'forOrganisation' => true,
            'overLimitPlaces' => 2,
            'extraPayment' => 'paid_twice',
            'senderName' => 'Walking club',
            'introText' => '<p>Hello Ann &amp; Bob</p>',
            'introPlain' => 'Hello Ann & Bob',
            'paymentUrl' => 'https://example.test/pay',
            'invoiceUrl' => 'https://example.test/invoice',
            'creditNoteUrl' => 'https://example.test/credit',
            'paymentInstructions' => [
                'amountDue' => '€ 12,10',
                'dueDate' => '01-04-2027',
                'reference' => 'RF18 1234',
                'bankAccount' => 'NL91 ABNA 0417 1643 00',
                'accountHolder' => 'Walking club',
                'terms' => 'Pay within 14 days.',
            ],
            'showData' => true,
            'fields' => [
                [
                    'label' => 'Name',
                    'value' => 'Ann',
                    'width' => 12,
                ],
                [
                    'label' => 'Empty',
                    'value' => '',
                    'width' => 12,
                ],
                [
                    'label' => 'Files',
                    'value' => 'x',
                    'files' => [[
                        'name' => 'a.pdf',
                        'url' => 'https://example.test/a.pdf',
                    ], [
                        'name' => 'b.pdf',
                        'url' => null,
                    ]],
                    'width' => 12,
                ],
                [
                    'label' => 'No files',
                    'value' => '',
                    'files' => [],
                    'width' => 12,
                ],
                [
                    'label' => 'Walkers',
                    'value' => [[[
                        'label' => 'Name',
                        'value' => 'Bob',
                    ], [
                        'label' => 'Age',
                        'value' => null,
                    ]]],
                    'width' => 12,
                ],
            ],
            'receipt' => new Receipt([
                new ReceiptLine('Ticket', 1210, context: new ReceiptLineContext(description: 'Adult'), vatParts: [VatPart::forLine($vat, 1210, true)]),
                new ReceiptLine('Shirt', 1000, context: new ReceiptLineContext(groupKey: 'merch', groupTitle: 'Merchandise', itemTitle: 'Shirt M'), vatParts: [VatPart::forLine($vat, 1000, true)]),
            ], 2210),
            'currency' => 'EUR',
            'reference' => 'ref-1',
            'paymentStatus' => 'completed',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function digest(FormInterface $form, object $branding): array
    {
        return [
            'hiveForm' => $form,
            'branding' => $branding,
            'senderName' => 'Walking club',
            'count' => 2,
            'from' => new \DateTimeImmutable('2027-03-01 07:00'),
            'until' => new \DateTimeImmutable('2027-03-02 07:00'),
            'entries' => [
                [
                    'reference' => 'AAAA-1',
                    'completedAt' => new \DateTimeImmutable('2027-03-01 10:00'),
                    'url' => 'https://example.test/s/1',
                ],
                [
                    'reference' => 'AAAA-2',
                    'completedAt' => null,
                    'url' => null,
                ],
            ],
            'notes' => ['yiggle_hive.mail.digest.open'],
        ];
    }
}
