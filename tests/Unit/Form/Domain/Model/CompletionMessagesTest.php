<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\CompletionMessages;

final class CompletionMessagesTest extends TestCase
{
    public function testDefaultsToNoCustomTexts(): void
    {
        $messages = new CompletionMessages();

        self::assertNull($messages->getSubmitLabel());
        self::assertNull($messages->getSuccessTitle());
        self::assertNull($messages->getSuccessText());
        self::assertNull($messages->getSuccessLink());
        self::assertNull($messages->getPaymentPendingTitle());
        self::assertNull($messages->getPaymentPendingText());
        self::assertNull($messages->getPaymentFailedTitle());
        self::assertNull($messages->getPaymentFailedText());
    }

    public function testWithersReturnANewInstanceAndLeaveTheOriginalUntouched(): void
    {
        $original = new CompletionMessages();
        $link = [
            'href' => '/home',
        ];

        $changed = $original
            ->withSubmitLabel('Register')
            ->withSuccessTitle('Thanks')
            ->withSuccessText('<p>See you</p>')
            ->withSuccessLink($link)
            ->withPaymentPendingTitle('Pending')
            ->withPaymentPendingText('<p>Waiting</p>')
            ->withPaymentFailedTitle('Failed')
            ->withPaymentFailedText('<p>Try again</p>');

        self::assertNotSame($original, $changed);
        self::assertEquals(new CompletionMessages(), $original);
        self::assertSame('Register', $changed->getSubmitLabel());
        self::assertSame('Thanks', $changed->getSuccessTitle());
        self::assertSame('<p>See you</p>', $changed->getSuccessText());
        self::assertSame($link, $changed->getSuccessLink());
        self::assertSame('Pending', $changed->getPaymentPendingTitle());
        self::assertSame('<p>Waiting</p>', $changed->getPaymentPendingText());
        self::assertSame('Failed', $changed->getPaymentFailedTitle());
        self::assertSame('<p>Try again</p>', $changed->getPaymentFailedText());
    }
}
