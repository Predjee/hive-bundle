<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Shared;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\RouterInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Payment\Application\PaymentRetryUrlGeneratorInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Kernel\AdminOnlyTestKernel;

/**
 * The worker runs on the admin kernel, which does not serve the website: the links it mails still go to the website.
 */
final class WebsiteLinksOnTheAdminKernelTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return AdminOnlyTestKernel::class;
    }

    public function testTheAdminKernelServesNoWebsitePage(): void
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);

        self::assertNull($router->getRouteCollection()->get('hive_invoice'));
        self::assertNull($router->getRouteCollection()->get('hive_pay'));
    }

    public function testTheWebsitePathsOfInvoicesAndPaymentsAreBuiltAnyway(): void
    {
        $paths = self::getContainer()->get(WebsitePathsInterface::class);
        self::assertInstanceOf(WebsitePathsInterface::class, $paths);

        self::assertSame('/_hive/en/invoice/inv-1?order=ord-1', $paths->path('hive_invoice', [
            'invoice' => 'inv-1',
            'order' => 'ord-1',
            '_locale' => 'en',
        ]));
        self::assertSame('/_hive/en/pay/sub-1', $paths->path('hive_pay', [
            'submission' => 'sub-1',
            '_locale' => 'en',
        ]));
    }

    public function testTheWorkerMailsAPaymentLinkFromTheAdminKernel(): void
    {
        $generator = self::getContainer()->get(PaymentRetryUrlGeneratorInterface::class);
        self::assertInstanceOf(PaymentRetryUrlGeneratorInterface::class, $generator);
        $submission = new Submission(new Form('admin-kernel'), 'sub-admin');
        $submission->returnTo('https://example.com/inschrijven');

        self::assertStringStartsWith('https://example.com/_hive/en/pay/sub-admin?', (string) $generator->generate($submission));
    }

    public function testASignedLinkFromTheAdminKernelOpensOnTheWebsite(): void
    {
        $paths = self::getContainer()->get(WebsitePathsInterface::class);
        $signer = self::getContainer()->get('yiggle_hive.uri_signer');
        self::assertInstanceOf(WebsitePathsInterface::class, $paths);
        self::assertInstanceOf(UriSigner::class, $signer);

        $link = $signer->sign('https://example.com' . $paths->path('hive_pay', [
            'submission' => 'sub-1',
            '_locale' => 'en',
        ]));

        self::assertStringStartsWith('https://example.com/_hive/en/pay/sub-1?', $link);
        self::assertTrue($signer->check($link));
    }
}
