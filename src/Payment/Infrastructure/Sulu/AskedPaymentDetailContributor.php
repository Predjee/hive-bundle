<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Payment\Application\PayAgainInterface;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The link to pay that a customer got, while they did not use it: to send another way.
 *
 * @internal
 */
final readonly class AskedPaymentDetailContributor implements SubmissionSectionsInterface
{
    private const string TEXT = 'yiggle_hive.submission.inbox.detail.notice.';

    public function __construct(
        private SubmissionPaymentRepositoryInterface $payments,
        private PayAgainInterface $payLinks,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $isAsked = Submission::of($submission)->getEnteredBy() !== null && $this->payments->latestOf($submission) === null;
        $url = $isAsked ? $this->payLinks->urlFor($submission) : null;
        if ($url === null) {
            return [];
        }

        return [
            SubmissionDetailSection::notice(NoticeTone::Pending, $this->translator->trans(self::TEXT . 'payment_asked', [], 'admin', $locale))
                ->withLink($url, $this->translator->trans(self::TEXT . 'payment_link', [], 'admin', $locale)),
        ];
    }
}
