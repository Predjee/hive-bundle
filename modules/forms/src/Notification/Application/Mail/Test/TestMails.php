<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Test;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionMailerInterface;
use Yiggle\Hive\Submission\Application\Sample\SampleSubmissionFactory;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Both mails of a form, filled with a sample submission in the form's language, sent to one address.
 *
 * @internal
 */
final readonly class TestMails
{
    public function __construct(
        private SampleSubmissionFactory $samples,
        private SubmissionMailerInterface $mailer,
        private FormLocale $locale,
    ) {
    }

    /**
     * @param string $origin scheme and host the sample's links point to
     * @return int how many mails went out; 0 without a valid sender address
     */
    public function send(FormInterface $form, string $to, string $origin): int
    {
        $sample = $this->locale->run($form, fn (): SubmissionInterface => $this->samples->create($form, $to, $origin));

        return $this->mailer->sendTestMails($sample, $to);
    }
}
