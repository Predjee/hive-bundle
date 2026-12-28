<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Invoice\CorrectableInvoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The invoices and credit notes of the submission's order, each a download link, for whoever may see invoices.
 *
 * @internal
 */
final readonly class InvoiceDocumentsDetailContributor implements SubmissionSectionsInterface
{
    private const string DOMAIN = 'admin';

    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        private SecurityCheckerInterface $securityChecker,
        private CorrectableInvoice $correctable,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        if (! $this->securityChecker->hasPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return [];
        }
        $documents = $this->invoices->forSubmissions([$submission->getUuid()])[$submission->getUuid()] ?? [];
        if ($documents === []) {
            return [];
        }
        $order = $documents[0]->getOrder();

        $section = SubmissionDetailSection::documents(array_map(fn (InvoiceInterface $invoice): array => [
            'label' => $this->translator->trans('yiggle_hive.submission.inbox.detail.document.' . $invoice->getType()->value, [
                '%number%' => $invoice->getNumber(),
                '%date%' => SiteClock::dayText($invoice->getIssueDate(), $locale, \IntlDateFormatter::MEDIUM),
                '%amount%' => $this->money->format($invoice->getTotalMinor(), $invoice->getCurrency(), $locale),
            ], self::DOMAIN, $locale),
            'href' => $this->urls->generate('hive_invoice_download', [
                'id' => $invoice->getId(),
            ]),
        ], $documents));

        return [$order !== null && $this->correctable->of($order) !== null ? $section->withActions($this->correct($submission, $locale)) : $section];
    }

    private function correct(SubmissionInterface $submission, string $locale): SectionAction
    {
        return new SectionAction(
            'invoice_correction',
            $this->translator->trans('yiggle_hive.commerce.invoice_correction.action', [], self::DOMAIN, $locale),
            'hive_invoice_correct',
            [
                'uuid' => $submission->getUuid(),
            ],
            dialog: 'invoice_correction',
        );
    }
}
