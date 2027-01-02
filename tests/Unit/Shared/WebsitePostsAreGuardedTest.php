<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Another site can make a visitor's browser post anything, so every website controller that takes a post decides who may send it.
 */
final class WebsitePostsAreGuardedTest extends TestCase
{
    /**
     * Either says which site sent it, itself or through a guard that does, or takes a signed link, which nobody else has.
     */
    private const string GUARD = '/\b(SameSite::(require|isProven)|(Cart|AskedMail|Return)Guard|PhoneAtDoor|checkRequest\()/';

    private const array OTHERWISE = [
        'AccessController' => 'no visitor: a gate proves itself with a key no browser sends by itself',
        'EInvoiceWebhookController' => 'no visitor: the channel checks the signature',
        'PaymentWebhookController' => 'no visitor: only the provider is believed',
        'WebhookController' => 'no visitor: a bridge checks the signature',
        'ReceiptPreviewController' => 'changes nothing',
        'SubmissionFlowController' => 'a Symfony form with its token',
    ];

    public function testEveryPostIsGuarded(): void
    {
        $open = [];
        foreach (Finder::create()->files()->in([\dirname(__DIR__, 3) . '/modules', \dirname(__DIR__, 3) . '/packages'])->exclude(['vendor', 'Admin', 'migrations'])->name('*Controller.php') as $file) {
            $takesPosts = preg_match("/methods: \\[[^\\]]*'(POST|PUT|PATCH|DELETE)'/", $file->getContents()) === 1;
            if ($takesPosts && ! \array_key_exists($file->getFilenameWithoutExtension(), self::OTHERWISE) && preg_match(self::GUARD, $file->getContents()) !== 1) {
                $open[] = $file->getRelativePathname();
            }
        }

        self::assertSame([], $open);
    }
}
