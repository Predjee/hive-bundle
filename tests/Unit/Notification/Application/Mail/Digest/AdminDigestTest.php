<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Application\Mail\Digest;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Digest\AdminDigest;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

final class AdminDigestTest extends TestCase
{
    private const string FROM = '2027-03-01 07:00:00';

    private const string UNTIL = '2027-03-02 07:00:00';

    public function testItListsTheCompletedSubmissionsOfThePeriodOldestFirst(): void
    {
        $form = new Form('wizard');
        $late = $this->submission($form, 'LATE', SubmissionStatus::Completed, '2027-03-02 06:59:59');
        $first = $this->submission($form, 'FIRST', SubmissionStatus::Completed, self::FROM);

        $digest = $this->collect($form, [$late, $first]);

        self::assertSame([$first, $late], $digest->submissions);
        self::assertSame(2, $digest->count());
        self::assertFalse($digest->isEmpty());
    }

    public function testItLeavesOutWhatIsOutsideThePeriodCancelledOrOfAnotherForm(): void
    {
        $form = new Form('wizard');

        $digest = $this->collect($form, [
            $this->submission($form, 'BEFORE', SubmissionStatus::Completed, '2027-03-01 06:59:59'),
            $this->submission($form, 'AT-THE-END', SubmissionStatus::Completed, self::UNTIL),
            $this->submission($form, 'CANCELLED', SubmissionStatus::Cancelled, '2027-03-01 12:00:00'),
            $this->submission($form, 'UNPAID', SubmissionStatus::AwaitingPayment, null),
            $this->submission(new Form('other'), 'OTHER', SubmissionStatus::Completed, '2027-03-01 12:00:00'),
        ]);

        self::assertTrue($digest->isEmpty());
        self::assertSame(0, $digest->count());
    }

    /**
     * @param list<SubmissionInterface> $submissions
     */
    private function collect(FormInterface $form, array $submissions): AdminDigest
    {
        return AdminDigest::collect($form, $submissions, new \DateTimeImmutable(self::FROM), new \DateTimeImmutable(self::UNTIL));
    }

    private function submission(FormInterface $form, string $reference, SubmissionStatus $status, ?string $completedAt): SubmissionInterface
    {
        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getForm')->willReturn($form);
        $submission->method('getReference')->willReturn($reference);
        $submission->method('getStatus')->willReturn($status);
        $submission->method('getCompletedAt')->willReturn($completedAt === null ? null : new \DateTimeImmutable($completedAt));

        return $submission;
    }
}
