<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Tests\Kernel\StatelessCsrfTestKernel;

/**
 * With the stateless `submit` CSRF token a first view starts no session and stays public; once the visitor posts,
 * Symfony's session listener makes every response private.
 */
final class FormPageHttpCacheFunctionalTest extends FormPageHttpCacheTestCase
{
    public function testTheFirstViewStartsNoSessionAndStaysPublic(): void
    {
        $this->createWizard();

        $this->client->request('GET', self::PAGE);

        self::assertResponseIsSuccessful();
        $this->assertShared($this->client->getResponse());
    }

    public function testAPostedStepAndTheViewsAfterItArePrivate(): void
    {
        $this->createWizard();

        $this->assertPrivate($this->postFirstStep());

        $this->client->request('GET', self::PAGE);
        self::assertResponseIsSuccessful();
        $this->assertPrivate($this->client->getResponse());
    }

    public function testTheWayBackIsNoAddressTheBrowserStillHas(): void
    {
        $this->createWizard();
        $this->postFirstStep();
        $this->client->followRedirects(false);
        $crawler = $this->client->request('GET', '/_hive/form/wizard-cache?return_to=' . urlencode(self::PAGE . '#form'));
        $this->client->submit($crawler->filter('button[name$="[finish]"]')->form());

        $address = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('~' . self::PAGE . '\?hive_sent=[0-9a-f]{8}#form$~', $address);
        $this->client->request('GET', $address);
        $this->assertPrivate($this->client->getResponse());
        self::assertSelectorExists('.hive-success-title');
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return StatelessCsrfTestKernel::class;
    }
}
