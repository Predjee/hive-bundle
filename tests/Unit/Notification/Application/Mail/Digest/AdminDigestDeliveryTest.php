<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Application\Mail\Digest;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Translation\TranslatableMessage;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Digest\AdminDigest;
use Yiggle\Hive\Notification\Application\Mail\Digest\AdminDigestDelivery;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestLogInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestNoteInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

final class AdminDigestDeliveryTest extends TestCase
{
    private const string NOW = '2027-03-02 07:00:00';

    /**
     * @var list<AdminDigest>
     */
    private array $sent = [];

    /**
     * @var array<string, array{at: \DateTimeImmutable, sent: bool}>
     */
    private array $log = [];

    private ?\DateTimeImmutable $lastSentAt = null;

    /**
     * @var list<array{\DateTimeImmutable, \DateTimeImmutable}>
     */
    private array $asked = [];

    public function testItMailsTheSubmissionsSinceTheLastSummaryAndLogsIt(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);
        $this->lastSentAt = new \DateTimeImmutable('2027-02-27 07:00:00');

        self::assertTrue($this->delivery([$this->completed($form, '2027-02-28 10:00:00')])->deliver($form));

        self::assertCount(1, $this->sent);
        self::assertSame(1, $this->sent[0]->count());
        self::assertEquals([[$this->lastSentAt, new \DateTimeImmutable(self::NOW)]], $this->asked);
        self::assertTrue($this->log[$form->getUuid()]['sent']);
    }

    public function testTheFirstSummaryCoversTheLastDay(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);

        $this->delivery([])->deliver($form);

        self::assertEquals([[new \DateTimeImmutable('2027-03-01 07:00:00'), new \DateTimeImmutable(self::NOW)]], $this->asked);
    }

    public function testNothingIsMailedWithoutSubmissionsButTheRunIsLogged(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);

        self::assertFalse($this->delivery([])->deliver($form));

        self::assertSame([], $this->sent);
        self::assertTrue($this->log[$form->getUuid()]['sent']);
    }

    public function testASummaryCarriesTheNotesAboutWorkLeft(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);

        $this->delivery([$this->completed($form, '2027-03-01 10:00:00')], [$this->note('2 orders are overdue')])->deliver($form);

        self::assertEquals([new TranslatableMessage('2 orders are overdue')], $this->sent[0]->notes);
    }

    public function testNotesAloneDoNotMakeASummaryWorthMailing(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);

        self::assertFalse($this->delivery([], [$this->note('2 orders are overdue')])->deliver($form));

        self::assertSame([], $this->sent);
    }

    public function testASummaryAlreadyClaimedTodayIsNotSentAgain(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);
        $delivery = $this->delivery([$this->completed($form, '2027-03-01 10:00:00')]);

        $delivery->deliver($form);
        self::assertFalse($delivery->deliver($form));

        self::assertCount(1, $this->sent);
    }

    public function testAFormThatDoesNotWantASummaryGetsNone(): void
    {
        foreach ([AdminMailMode::PerSubmission, AdminMailMode::None] as $mode) {
            $form = $this->form($mode);

            self::assertFalse($this->delivery([$this->completed($form, '2027-03-01 10:00:00')])->deliver($form));
        }

        self::assertSame([], $this->sent);
        self::assertSame([], $this->log);
    }

    public function testAFailedMailReleasesTheClaimSoARetrySendsIt(): void
    {
        $form = $this->form(AdminMailMode::DailyDigest);
        $failing = new AdminDigestDelivery($this->log(), $this->submissions([$this->completed($form, '2027-03-01 10:00:00')]), new class() implements AdminDigestMailerInterface {
            public function send(AdminDigest $digest): void
            {
                throw new \RuntimeException('The mail server is down.');
            }
        }, new MockClock(self::NOW));

        try {
            $failing->deliver($form);
            self::fail('The failure must reach the queue, so it retries.');
        } catch (\RuntimeException) {
        }

        self::assertSame([], $this->log);
        self::assertTrue($this->delivery([$this->completed($form, '2027-03-01 10:00:00')])->deliver($form));
    }

    /**
     * @param list<SubmissionInterface> $submissions
     * @param list<AdminDigestNoteInterface> $notes
     */
    private function delivery(array $submissions, array $notes = []): AdminDigestDelivery
    {
        $mailer = new class($this->sent) implements AdminDigestMailerInterface {
            /**
             * @param list<AdminDigest> $sent
             */
            public function __construct(
                private array &$sent,
            ) {
            }

            public function send(AdminDigest $digest): void
            {
                $this->sent[] = $digest;
            }
        };

        return new AdminDigestDelivery($this->log(), $this->submissions($submissions), $mailer, new MockClock(self::NOW), $notes);
    }

    private function note(string $text): AdminDigestNoteInterface
    {
        return new readonly class($text) implements AdminDigestNoteInterface {
            public function __construct(
                private string $text,
            ) {
            }

            public function notesFor(FormInterface $form): array
            {
                return [new TranslatableMessage($this->text)];
            }
        };
    }

    /**
     * @param list<SubmissionInterface> $submissions
     */
    private function submissions(array $submissions): SubmissionRepositoryInterface
    {
        $repository = $this->createStub(SubmissionRepositoryInterface::class);
        $repository->method('findCompletedBetween')->willReturnCallback(function (string $formUuid, \DateTimeImmutable $from, \DateTimeImmutable $until) use ($submissions): array {
            $this->asked[] = [$from, $until];

            return $submissions;
        });

        return $repository;
    }

    private function log(): AdminDigestLogInterface
    {
        return new class($this->log, $this->lastSentAt) implements AdminDigestLogInterface {
            /**
             * @param array<string, array{at: \DateTimeImmutable, sent: bool}> $log
             */
            public function __construct(
                private array &$log,
                private readonly ?\DateTimeImmutable $lastSentAt,
            ) {
            }

            public function claim(string $formUuid, \DateTimeImmutable $at): bool
            {
                if (isset($this->log[$formUuid])) {
                    return false;
                }
                $this->log[$formUuid] = [
                    'at' => $at,
                    'sent' => false,
                ];

                return true;
            }

            public function markSent(string $formUuid, \DateTimeImmutable $at): void
            {
                $this->log[$formUuid]['sent'] = true;
            }

            public function release(string $formUuid, \DateTimeImmutable $at): void
            {
                unset($this->log[$formUuid]);
            }

            public function lastSentAt(string $formUuid): ?\DateTimeImmutable
            {
                return $this->lastSentAt;
            }
        };
    }

    private function form(AdminMailMode $mode): Form
    {
        $form = new Form('wizard');
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withMode($mode)));

        return $form;
    }

    private function completed(Form $form, string $completedAt): SubmissionInterface
    {
        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getForm')->willReturn($form);
        $submission->method('getStatus')->willReturn(SubmissionStatus::Completed);
        $submission->method('getCompletedAt')->willReturn(new \DateTimeImmutable($completedAt));

        return $submission;
    }
}
