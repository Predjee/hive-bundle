<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Application\Mail;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Notification\Application\Mail\Composition\ReceivedMailWording;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

final class ReceivedMailWordingTest extends TestCase
{
    /**
     * @return iterable<string, array{SubmissionStatus, int, int, string}>
     */
    public static function submissions(): iterable
    {
        yield 'a question' => [SubmissionStatus::Completed, 0, 0, 'message'];
        yield 'a place at something' => [SubmissionStatus::Completed, 2, 1500, 'place'];
        yield 'something bought' => [SubmissionStatus::Completed, 0, 1500, 'order'];
        yield 'nobody is registered before the money is in' => [SubmissionStatus::AwaitingPayment, 2, 1500, 'to_pay'];
    }

    #[DataProvider('submissions')]
    public function testTheMailFitsWhatSomebodyDid(SubmissionStatus $status, int $places, int $total, string $expected): void
    {
        $submission = self::createStub(SubmissionInterface::class);
        $submission->method('getStatus')->willReturn($status);
        $submission->method('getTotalAmountMinor')->willReturn($total);
        $holds = self::createStub(SubmissionHoldsInterface::class);
        $holds->method('heldPlaces')->willReturn($places);

        $wording = new ReceivedMailWording($holds, new IdentityTranslator())->wording(new Form('walk'), $submission);

        self::assertSame('yiggle_hive.mail.received.' . $expected . '.subject', $wording->subject);
    }
}
