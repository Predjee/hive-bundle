<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailContributorInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The invoices and credit notes of the submission's order, each a download link, for whoever may see invoices.
 *
 * @internal
 */
final readonly class InvoiceDocumentsDetailContributor implements SubmissionDetailContributorInterface
{
    private const string DOMAIN = 'admin';

    public function __construct(
        private OrderRepositoryInterface $orders,
        private InvoiceRepositoryInterface $invoices,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        if (! $this->securityChecker->hasPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return [];
        }
        $order = $this->orders->findBySubmission($submission);
        $documents = $order === null ? [] : $this->invoices->forOrder($order);
        if ($documents === []) {
            return [];
        }

        return [SubmissionDetailSection::documents(array_map(fn (InvoiceInterface $invoice): array => [
            'label' => $this->translator->trans('yiggle_hive.submission.inbox.detail.document.' . $invoice->getType()->value, [
                '%number%' => $invoice->getNumber(),
                '%date%' => \IntlDateFormatter::formatObject($invoice->getIssuedAt(), [\IntlDateFormatter::MEDIUM, \IntlDateFormatter::NONE], $locale),
                '%amount%' => $this->money->format($invoice->getTotalMinor(), $invoice->getCurrency(), $locale),
            ], self::DOMAIN, $locale),
            'href' => $this->urls->generate('hive_invoice_download', [
                'id' => $invoice->getId(),
            ]),
        ], $documents))];
    }

    #[\Override]
    public function actionRoutes(): array
    {
        return [];
    }

    #[\Override]
    public function timeline(SubmissionInterface $submission): array
    {
        return [];
    }
}
