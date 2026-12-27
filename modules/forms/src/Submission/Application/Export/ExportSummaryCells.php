<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The export's first columns: date and reference, and for a form that costs money the totals and payment status.
 *
 * @internal
 */
final readonly class ExportSummaryCells
{
    private const string DOMAIN = 'yiggle_hive';

    public function __construct(
        private TranslatorInterface $translator,
        private FormPaymentProfileInterface $payments = new NoPaymentProfile(),
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    /**
     * @return list<string>
     */
    public function headers(FormInterface $form): array
    {
        $headers = [$this->trans('submission.csv.date'), $this->trans('submission.csv.reference')];
        if ($this->payments->costsMoney($form)) {
            array_push($headers, $this->totalHeader($form), $this->trans('submission.csv.total_excl_vat'), $this->trans('submission.csv.vat'));
        }
        if ($this->payments->collectsPayment($form)) {
            $headers[] = $this->trans('submission.csv.status');
        }

        return $headers;
    }

    /**
     * @return array<string, string|\DateTimeImmutable|ExportAmount>
     */
    public function of(FormInterface $form, SubmissionInterface $submission, ?ReceiptInterface $receipt): array
    {
        $cells = [
            $this->trans('submission.csv.date') => $this->clock->local($submission->getCreatedAt()),
            $this->trans('submission.csv.reference') => $submission->getReference(),
        ];
        if ($receipt !== null) {
            $currency = Currency::of($receipt->getCurrency());
            $cells[$this->totalHeader($form)] = new ExportAmount($receipt->getTotalMinor(), $currency);
            $cells[$this->trans('submission.csv.total_excl_vat')] = new ExportAmount($receipt->getSubtotalMinor(), $currency);
            $cells[$this->trans('submission.csv.vat')] = new ExportAmount($receipt->getVatMinor(), $currency);
        }
        if ($this->payments->collectsPayment($form)) {
            $cells[$this->trans('submission.csv.status')] = $this->trans('submission.status.' . $submission->getStatus()->value);
        }

        return $cells;
    }

    private function trans(string $id): string
    {
        return $this->translator->trans(self::DOMAIN . '.' . $id, [], self::DOMAIN);
    }

    /**
     * Paid online, the total is what was paid; paid in cash or by transfer, it is what is owed.
     */
    private function totalHeader(FormInterface $form): string
    {
        return $this->trans($this->payments->collectsPayment($form) ? 'submission.csv.total_paid' : 'submission.csv.total');
    }
}
