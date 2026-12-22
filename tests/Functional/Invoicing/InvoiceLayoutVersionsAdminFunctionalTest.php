<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use PHPUnit\Framework\Attributes\DataProvider;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\FixedInvoiceLayoutAuthors;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

final class InvoiceLayoutVersionsAdminFunctionalTest extends FunctionalTestCase
{
    private const string URI = '/admin/api/hive/invoice-layout/versions';

    private const string GONE_BLOCK = 'acme.gone';

    public function testWithoutASavedLayoutThereAreNoVersions(): void
    {
        $this->send(self::URI);

        self::assertResponseIsSuccessful();
        self::assertSame([], $this->json()['versions']);
    }

    public function testEveryVersionShowsWhoSavedItAndHowManyInvoicesUseIt(): void
    {
        [$first, $second] = $this->twoVersions();
        $this->issueInvoiceWith($first, 'INV-1');
        $this->issueInvoiceWith($first, 'INV-2');

        $this->send(self::URI);

        self::assertResponseIsSuccessful();
        self::assertSame([
            [
                'id' => $second->getId(),
                'number' => 2,
                'savedAt' => '2027-03-02T09:00:00+00:00',
                'savedBy' => null,
                'houseStyleOnly' => false,
                'invoices' => 0,
                'current' => true,
            ],
            [
                'id' => $first->getId(),
                'number' => 1,
                'savedAt' => '2027-03-01T09:00:00+00:00',
                'savedBy' => FixedInvoiceLayoutAuthors::EDITOR_NAME,
                'houseStyleOnly' => false,
                'invoices' => 2,
                'current' => false,
            ],
        ], $this->json()['versions']);
    }

    public function testAVersionAnInvoiceAddedForANewHouseStyleSaysSo(): void
    {
        [, $second] = $this->twoVersions();
        $layout = $second->getLayout();
        $brand = StandardInvoiceLayout::brand()->toArray();
        $brand['accent'] = '#0f766e';
        $layout->saveVersion($second->definition(), null, InvoiceBrand::fromArray($brand), InvoiceFixtures::anyBlock(), null, new \DateTimeImmutable('2027-03-04 09:00'));
        $this->em->flush();

        $this->send(self::URI);

        self::assertSame([true, false, false], array_column($this->json()['versions'], 'houseStyleOnly'));
    }

    public function testAVersionOpensAsSavedWithABlockThatIsNoLongerInstalled(): void
    {
        [$first] = $this->twoVersions();

        $this->send(self::URI . '/' . $first->getId());

        self::assertResponseIsSuccessful();
        $layout = $this->json();
        self::assertSame(1, $layout['version']['number']);
        self::assertContains(self::GONE_BLOCK, array_column($layout['definition']['zones']['notes'], 'block'));
    }

    public function testAVersionPreviewRendersItAsSaved(): void
    {
        [$first] = $this->twoVersions();
        $this->issueInvoiceWith($first, 'F-2027-0001');

        $this->send(self::URI . '/' . $first->getId() . '/preview?source=latest&locale=nl');

        self::assertResponseIsSuccessful();
        self::assertSame('inline', explode(';', (string) $this->client->getResponse()->headers->get('Content-Disposition'))[0]);
        self::assertStringStartsWith('%PDF', (string) $this->client->getResponse()->getContent());
    }

    public function testAVersionPreviewWithTheLatestInvoiceIsRefusedWhileNoneIsIssued(): void
    {
        [$first] = $this->twoVersions();

        $this->send(self::URI . '/' . $first->getId() . '/preview?source=latest&locale=nl');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('There is no issued invoice you may see yet, so there is no latest invoice to show.', $this->json()['message']);
    }

    public function testAnUnknownVersionIsNotFound(): void
    {
        $this->twoVersions();
        $this->expectLoggedErrors('/NotFoundHttpException/');

        $this->send(self::URI . '/0190d7c4-0000-7000-8000-000000000000');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testAVersionIsNeverChangedOrRemoved(): void
    {
        [$first] = $this->twoVersions();

        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            $this->send(self::URI . '/' . $first->getId(), $method);
            self::assertResponseStatusCodeSame(Response::HTTP_METHOD_NOT_ALLOWED);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function readRequests(): iterable
    {
        yield 'the list' => [''];
        yield 'a version' => ['/{id}'];
        yield 'a preview' => ['/{id}/preview'];
    }

    #[DataProvider('readRequests')]
    public function testTheShopSettingsViewPermissionIsRequired(string $path): void
    {
        [$first] = $this->twoVersions();
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);
        $checker->deny(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW);

        $this->send(self::URI . str_replace('{id}', $first->getId(), $path));

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    /**
     * Version 1 by a known editor with a block that is no longer installed, version 2 by a removed user.
     *
     * @return array{InvoiceLayoutVersion, InvoiceLayoutVersion}
     */
    private function twoVersions(): array
    {
        $withGoneBlock = StandardInvoiceLayout::definition()->toArray();
        $withGoneBlock['zones']['notes'][] = [
            'block' => self::GONE_BLOCK,
            'settings' => [],
        ];

        $layout = new InvoiceLayout(CurrentInvoiceLayout::STANDARD_NAME, new \DateTimeImmutable('2027-03-01 09:00'));
        $first = $layout->saveVersion(InvoiceLayoutDefinition::fromArray($withGoneBlock), null, StandardInvoiceLayout::brand(), InvoiceFixtures::anyBlock(), FixedInvoiceLayoutAuthors::EDITOR, new \DateTimeImmutable('2027-03-01 09:00'));
        $this->em->persist($layout);
        $this->em->flush();
        $second = $layout->saveVersion(StandardInvoiceLayout::definition(), null, StandardInvoiceLayout::brand(), InvoiceFixtures::anyBlock(), 99, new \DateTimeImmutable('2027-03-02 09:00'));
        $this->em->flush();

        return [$first, $second];
    }

    private function issueInvoiceWith(InvoiceLayoutVersion $version, string $number): void
    {
        $form = new Form('versions-form-' . $number);
        $submission = new Submission($form, 'versions-submission-' . $number);
        $order = InvoiceFixtures::order($submission);
        $invoice = Invoice::forOrder($order, InvoiceFixtures::completeShop(), $version, $number, new \DateTimeImmutable('2027-03-03'));
        foreach ([$form, $submission, $order, $invoice] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
    }

    private function send(string $uri, string $method = 'GET'): void
    {
        $this->client->disableReboot();
        $this->client->request($method, $uri);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
