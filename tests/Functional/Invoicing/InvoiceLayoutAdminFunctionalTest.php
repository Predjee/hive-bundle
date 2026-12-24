<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use PHPUnit\Framework\Attributes\DataProvider;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\FakeInvoiceLogoSource;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

final class InvoiceLayoutAdminFunctionalTest extends FunctionalTestCase
{
    private const string URI = '/admin/api/hive/invoice-layout';

    public function testBeforeTheFirstSaveTheStandardLayoutShowsWithoutAVersion(): void
    {
        $this->send('GET', self::URI);

        self::assertResponseIsSuccessful();
        $data = $this->json();
        self::assertTrue($data['canEdit']);
        self::assertSame(['en', 'nl'], $data['locales']);
        self::assertNull($data['layout']['version']);
        self::assertFalse($data['layout']['hasLogo']);
        self::assertSame(StandardInvoiceLayout::definition()->toArray(), $data['layout']['definition']);
        self::assertSame('header_left', $data['zones'][0]['key']);
        self::assertSame(['every_line', 'grouped'], array_column($data['bodyModes'], 'value'));

        $blocks = array_column($data['blocks'], null, 'key');
        self::assertTrue($blocks['hive.lines']['required']);
        self::assertFalse($blocks['hive.logo']['required']);
        self::assertSame(['header_left', 'header_right'], $blocks['hive.logo']['zones']);
        self::assertSame([
            'name' => 'size',
            'type' => 'choice',
            'label' => 'yiggle_hive.commerce.invoice_layout.block.logo.size',
            'choices' => [
                [
                    'value' => 'small',
                    'label' => 'yiggle_hive.commerce.invoice_layout.block.logo.size_small',
                ],
                [
                    'value' => 'medium',
                    'label' => 'yiggle_hive.commerce.invoice_layout.block.logo.size_medium',
                ],
                [
                    'value' => 'large',
                    'label' => 'yiggle_hive.commerce.invoice_layout.block.logo.size_large',
                ],
            ],
            'default' => 'medium',
        ], $blocks['hive.logo']['settings'][0]);
        self::assertNull($this->layout(), 'Reading the layout never stores one.');
    }

    public function testSavingKeepsTheHouseStyleAndItsLogoInTheVersion(): void
    {
        $this->houseStyle(new BrandOverrides(colors: [
            'primary_text' => BrandColor::fromHex('#1D4ED8'),
        ], logo: BrandLogo::fromMedia(FakeInvoiceLogoSource::PNG)));

        $this->send('PUT', self::URI, [
            'definition' => $this->definition(),
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->json()['version']['number']);
        self::assertTrue($this->json()['hasLogo']);
        $version = $this->layout()?->getCurrentVersion();
        self::assertInstanceOf(InvoiceLayoutVersion::class, $version);
        self::assertSame('#1d4ed8', $version->brand()->accent);
        self::assertSame(base64_decode(FakeInvoiceLogoSource::PNG_BASE64, true), $version->logo()?->bytes);

        $this->send('PUT', self::URI, [
            'definition' => $this->definition(),
        ]);
        self::assertSame(1, $this->json()['version']['number'], 'An unchanged layout makes no new version.');

        $this->houseStyle(new BrandOverrides(colors: [
            'primary_text' => BrandColor::fromHex('#B45309'),
        ]));
        $this->send('GET', self::URI);
        self::assertArrayNotHasKey('changed', $this->json()['houseStyle'], 'A changed house style needs no step in the editor.');
        $this->send('PUT', self::URI, [
            'definition' => $this->definition(),
        ]);
        self::assertSame(2, $this->json()['version']['number'], 'Saving takes the current house style.');
        self::assertFalse($this->json()['hasLogo']);
    }

    public function testARefusedLayoutNamesEveryReasonWithItsPlace(): void
    {
        $definition = $this->definition();
        $definition['zones']['body'] = [];
        $definition['zones']['notes'][] = [
            'block' => 'hive.logo',
            'settings' => [],
        ];

        $this->send('PUT', self::URI, [
            'definition' => $definition,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $paths = array_column($this->json()['errors'], 'property');
        self::assertContains('definition.blocks.hive.lines', $paths);
        self::assertContains('definition.zones.notes.' . (\count($definition['zones']['notes']) - 1), $paths);
        self::assertNull($this->layout()?->getCurrentVersion());
    }

    public function testAHouseStyleTooLightForPaperOrWithABrokenLogoCannotBePublished(): void
    {
        $this->houseStyle(new BrandOverrides(colors: [
            'primary_text' => BrandColor::fromHex('#FFE680'),
        ]));
        $this->send('PUT', self::URI, [
            'definition' => $this->definition(),
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame(['definition.brand.accent'], array_column($this->json()['errors'], 'property'));

        $this->houseStyle(new BrandOverrides(logo: BrandLogo::fromMedia(FakeInvoiceLogoSource::TEXT_FILE)));
        $this->send('PUT', self::URI, [
            'definition' => $this->definition(),
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame(['definition.style.logo'], array_column($this->json()['errors'], 'property'));
        self::assertNull($this->layout()?->getCurrentVersion());
    }

    public function testThePreviewRendersTheUnsavedLayoutWithTheSampleInvoice(): void
    {
        $this->send('POST', self::URI . '/preview', [
            'definition' => $this->definition(),
            'source' => 'sample',
            'locale' => 'nl',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('inline', explode(';', (string) $this->client->getResponse()->headers->get('Content-Disposition'))[0]);
        self::assertStringStartsWith('%PDF', (string) $this->client->getResponse()->getContent());
        self::assertNull($this->layout(), 'A preview stores nothing.');
    }

    public function testThePreviewWithTheLatestInvoiceIsRefusedWhileNoneIsIssued(): void
    {
        $this->send('GET', self::URI);
        self::assertFalse($this->json()['hasInvoice']);

        $this->send('POST', self::URI . '/preview', [
            'definition' => $this->definition(),
            'source' => 'latest',
            'locale' => 'nl',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('There is no issued invoice you may see yet, so there is no latest invoice to show.', $this->json()['message']);
    }

    public function testOnceAnInvoiceIsIssuedThePreviewShowsIt(): void
    {
        $this->issueInvoice('latest-preview-form');

        $this->send('GET', self::URI);
        self::assertTrue($this->json()['hasInvoice']);

        $this->send('POST', self::URI . '/preview', [
            'definition' => $this->definition(),
            'source' => 'latest',
            'locale' => 'nl',
        ]);

        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('%PDF', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function unreadableInvoices(): iterable
    {
        yield 'no permission on submissions' => [false];
        yield 'no permission on the form' => [true];
    }

    #[DataProvider('unreadableInvoices')]
    public function testThePreviewNeverShowsAnInvoiceTheEditorMayNotRead(bool $onlyTheForm): void
    {
        $form = $this->issueInvoice('restricted-preview-form');
        $onlyTheForm
            ? $this->securityChecker()->denyObject($form->getUuid())
            : $this->securityChecker()->deny(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $this->send('GET', self::URI);
        self::assertFalse($this->json()['hasInvoice']);

        $this->send('POST', self::URI . '/preview', [
            'definition' => $this->definition(),
            'source' => 'latest',
            'locale' => 'nl',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testThePreviewShowsNoInvoiceToWhoMayNotSeeInvoices(): void
    {
        $this->issueInvoice('invoices-denied-preview-form');
        $this->securityChecker()->deny(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $this->send('GET', self::URI);
        self::assertFalse($this->json()['hasInvoice']);

        $this->send('POST', self::URI . '/preview', [
            'definition' => $this->definition(),
            'source' => 'latest',
            'locale' => 'nl',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $this->send('POST', self::URI . '/preview', [
            'definition' => $this->definition(),
            'source' => 'sample',
            'locale' => 'nl',
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function deniedRequests(): iterable
    {
        yield 'reading without view' => ['GET', '', PermissionTypes::VIEW];
        yield 'previewing without view' => ['POST', '/preview', PermissionTypes::VIEW];
        yield 'saving without edit' => ['PUT', '', PermissionTypes::EDIT];
    }

    #[DataProvider('deniedRequests')]
    public function testTheShopSettingsPermissionIsRequired(string $method, string $path, string $permission): void
    {
        $this->securityChecker()->deny(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, $permission);

        $this->send($method, self::URI . $path, $method === 'GET' ? null : [
            'definition' => $this->definition(),
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertNull($this->layout());
    }

    public function testWhoMayOnlyViewCannotEdit(): void
    {
        $this->securityChecker()->deny(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT);

        $this->send('GET', self::URI);

        self::assertFalse($this->json()['canEdit']);
    }

    /**
     * @return array<string, mixed>
     */
    private function definition(): array
    {
        return StandardInvoiceLayout::definition()->toArray();
    }

    private function houseStyle(BrandOverrides $overrides): void
    {
        $houseStyle = $this->em->find(HouseStyle::class, HouseStyle::ID);
        if (! $houseStyle instanceof HouseStyle) {
            $houseStyle = new HouseStyle();
            $this->em->persist($houseStyle);
        }
        $houseStyle->restyle($overrides);
        $this->em->flush();
    }

    private function layout(): ?InvoiceLayout
    {
        $this->em->clear();

        return $this->em->getRepository(InvoiceLayout::class)->findOneBy([]);
    }

    private function securityChecker(): TestSecurityChecker
    {
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);

        return $checker;
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    private function send(string $method, string $uri, ?array $payload = null): void
    {
        $this->client->disableReboot();
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: $payload === null ? null : json_encode($payload, \JSON_THROW_ON_ERROR));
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

    private function issueInvoice(string $formName): Form
    {
        $layout = new InvoiceLayout(CurrentInvoiceLayout::STANDARD_NAME, new \DateTimeImmutable('2027-03-01 09:00'));
        $version = $layout->saveVersion(StandardInvoiceLayout::definition(), null, StandardInvoiceLayout::brand(), InvoiceFixtures::anyBlock(), null, new \DateTimeImmutable('2027-03-01 09:00'));
        $form = new Form($formName);
        $submission = new Submission($form, $formName . '-submission');
        $order = InvoiceFixtures::order($submission);
        $invoice = Invoice::forOrder($order, InvoiceFixtures::completeShop(), $version, 'F-2027-0042', new \DateTimeImmutable('2027-03-03'));
        foreach ([$layout, $form, $submission, $order, $invoice] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        return $form;
    }
}
