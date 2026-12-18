<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Application\Layout\SampleInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;
use Yiggle\Hive\Invoicing\Infrastructure\Twig\HtmlInvoiceRenderer;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

/**
 * The shipped blocks through their real templates, on the sample invoice the editor previews.
 */
final class InvoiceLayoutRenderingFunctionalTest extends FunctionalTestCase
{
    public function testEveryBlockRendersInItsZoneWithTheLayoutsLook(): void
    {
        $html = $this->html(self::definition('every_line'), InvoiceLogo::fromBytes("\x89PNG\r\n\x1a\n" . 'logo'));

        self::assertStringContainsString('color: #1d4ed8', $html);
        self::assertStringContainsString('h1 { font-family: "DejaVu Serif", serif', $html);
        self::assertStringContainsString('src="data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n" . 'logo') . '"', $html);
        self::assertStringContainsString('height: 25mm', $html);
        self::assertStringContainsString('Voorbeeld Evenementen', $html);
        self::assertStringContainsString('Sam Jansen', $html);
        self::assertSame(2, substr_count($html, 'Kaartje, volwassene'));
        self::assertStringContainsString('Bedankt voor uw bestelling', $html);
        self::assertStringContainsString('hive-page-counter', $html);
        self::assertSame(1, substr_count($html, 'NL91 ABNA 0417 1643 00'), 'Only the payment instructions show the IBAN the seller block hides.');
        self::assertStringContainsString('Betaald via iDEAL.', $html);
    }

    public function testAnInvoiceThatAsksForMoneySaysHowMuchByWhenAndWithWhichReference(): void
    {
        $sample = $this->sample();
        $html = $this->html(self::definition('every_line'), null);

        self::assertMatchesRegularExpression('/<strong>€\s65,00<\/strong>/u', $html);
        self::assertStringContainsString($sample->getPaymentReference(), $html);
        self::assertStringContainsString('Graag betalen binnen 14 dagen, uiterlijk op 16 maart 2027', $html);
        self::assertMatchesRegularExpression('#<img src="data:image/svg\+xml;base64,[A-Za-z0-9+/=]+" alt="[^"]+"#', $html);
        self::assertStringNotContainsString('Dit bedrag is betaald', $html, 'An invoice that asks for money is not paid yet.');
        self::assertStringNotContainsString('This amount has been paid', $html, 'An invoice that asks for money is not paid yet.');
    }

    public function testGroupedLinesShowTheTicketOnceWithTheSummedQuantity(): void
    {
        $html = $this->html(self::definition('grouped'), null);

        self::assertSame(1, substr_count($html, 'Kaartje, volwassene'));
        self::assertMatchesRegularExpression('/Kaartje, volwassene<\/td>\s*<td class="hive-num">2<\/td>/', $html);
        self::assertStringContainsString('65,00', $html);
    }

    public function testTextFromTheEditorIsEscapedAndABlockNoLongerRegisteredIsLeftOut(): void
    {
        $definition = self::definitionArray('every_line');
        $definition['zones']['notes'][] = [
            'block' => 'hive.free_text',
            'settings' => [
                'text' => '<script>alert(1)</script>',
            ],
        ];
        $definition['zones']['notes'][] = [
            'block' => 'app.removed',
            'settings' => [],
        ];

        $html = $this->html(InvoiceLayoutDefinition::fromArray($definition), null);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testTheStandardLayoutHoldsEveryRequiredBlockOfTheShippedOnes(): void
    {
        $registry = self::getContainer()->get(InvoiceBlockRegistry::class);
        self::assertInstanceOf(InvoiceBlockRegistry::class, $registry);

        $version = new InvoiceLayout('Standard', new \DateTimeImmutable())
            ->saveVersion(StandardInvoiceLayout::definition(), null, StandardInvoiceLayout::brand(), $registry, null, new \DateTimeImmutable());

        self::assertSame(1, $version->getNumber());
        self::assertSame([
            'hive.buyer_address', 'hive.document_title', 'hive.free_text', 'hive.invoice_details', 'hive.lines', 'hive.logo',
            'hive.page_number', 'hive.payment_details', 'hive.payment_instructions', 'hive.payment_qr_code', 'hive.seller', 'hive.tax_note', 'hive.totals',
        ], self::sorted(array_keys($registry->all())));
    }

    public function testAHostReplacesTheStylesheetBlockAndTheBrandsFontIsEmbedded(): void
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $loader = $twig->getLoader();
        $twig->setLoader(new ChainLoader([new ArrayLoader([
            'host_page.html.twig' => "{% extends '@YiggleHive/invoicing/page.html.twig' %}{% block hive_invoice_head %}<meta name=\"host\" content=\"yes\">{% endblock %}",
        ]), $loader]));
        $template = $twig->load('host_page.html.twig');

        self::assertTrue($template->hasBlock('hive_invoice_styles'));
        self::assertTrue($template->hasBlock('hive_invoice_head'));

        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        self::assertIsString($projectDir);
        $dir = $projectDir . '/public/fonts';
        $file = 'brand-test-' . bin2hex(random_bytes(3)) . '.ttf';
        $created = ! is_dir($projectDir . '/public');
        @mkdir($dir, recursive: true);
        file_put_contents($dir . '/' . $file, 'ttf-bytes');
        try {
            $brand = InvoiceBrand::fromArray([
                'accent' => '#1D4ED8',
                'body' => [
                    'family' => 'House Sans',
                    'fallback' => 'sans-serif',
                    'regular' => '/fonts/' . $file,
                ],
            ]);
            $renderer = self::getContainer()->get(HtmlInvoiceRenderer::class);
            self::assertInstanceOf(HtmlInvoiceRenderer::class, $renderer);
            $html = $renderer->renderWithLayout($this->sample(), 'nl', self::definition('every_line'), null, $brand)->content;
        } finally {
            @unlink($dir . '/' . $file);
            if ($created) {
                @rmdir($dir);
                @rmdir($projectDir . '/public');
            }
        }

        self::assertStringContainsString('font-family: "House Sans"; src: url("data:font/ttf;base64,' . base64_encode('ttf-bytes') . '")', $html);
        self::assertStringContainsString('body { font-family: "House Sans", sans-serif', $html);
    }

    public function testTheStandardLayoutPutsTheSellerInThreeFooterColumnsAndItsNameOnTop(): void
    {
        $html = $this->html(StandardInvoiceLayout::definition(), null);

        self::assertMatchesRegularExpression('#<div class="hive-footer">\s*<table class="hive-row hive-seller-columns">#', $html);
        $columns = substr($html, (int) strpos($html, 'class="hive-row hive-seller-columns"'));
        self::assertSame(3, substr_count(substr($columns, 0, (int) strpos($columns, '</table>')), '<td>'));
        self::assertMatchesRegularExpression('#<p class="hive-seller-name"><strong>Voorbeeld Evenementen</strong></p>#', $html);
        self::assertStringContainsString('margin: 45mm 20mm 47mm 20mm', $html);
    }

    public function testTheConfiguredRendererTurnsTheSamePageIntoAPdf(): void
    {
        $renderer = self::getContainer()->get(InvoiceLayoutRendererInterface::class);
        self::assertInstanceOf(InvoiceLayoutRendererInterface::class, $renderer);

        $rendered = $renderer->renderWithLayout($this->sample(), 'nl', self::definition('every_line'), InvoiceLogo::fromBytes((string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true)), self::brand());

        self::assertSame('application/pdf', $rendered->mimeType);
        self::assertStringStartsWith('%PDF', $rendered->content);
    }

    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    private static function sorted(array $keys): array
    {
        sort($keys);

        return $keys;
    }

    private function html(InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo): string
    {
        $renderer = self::getContainer()->get(HtmlInvoiceRenderer::class);
        self::assertInstanceOf(HtmlInvoiceRenderer::class, $renderer);

        return $renderer->renderWithLayout($this->sample(), 'nl', $definition, $logo, self::brand())->content;
    }

    private static function brand(): InvoiceBrand
    {
        return InvoiceBrand::fromArray([
            'accent' => '#1D4ED8',
            'body' => [
                'family' => 'DejaVu Sans',
                'fallback' => 'sans-serif',
            ],
            'heading' => [
                'family' => 'DejaVu Serif',
                'fallback' => 'serif',
            ],
        ]);
    }

    private function sample(): SampleInvoice
    {
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        return SampleInvoice::in($translator, 'nl', new \DateTimeImmutable('2027-03-02'));
    }

    private static function definition(string $bodyMode): InvoiceLayoutDefinition
    {
        return InvoiceLayoutDefinition::fromArray(self::definitionArray($bodyMode));
    }

    /**
     * @return array<string, mixed>
     */
    private static function definitionArray(string $bodyMode): array
    {
        $block = static fn (string $key, array $settings = []): array => [
            'block' => $key,
            'settings' => $settings,
        ];

        return [
            'bodyMode' => $bodyMode,
            'style' => [
                'footerText' => [
                    'en' => 'Thank you',
                    'nl' => 'Bedankt voor uw bestelling',
                ],
            ],
            'zones' => [
                'header_left' => [$block('hive.logo', [
                    'size' => 'large',
                ])],
                'header_right' => [$block('hive.document_title'), $block('hive.seller', [
                    'showIban' => false,
                ])],
                'address_window' => [$block('hive.buyer_address')],
                'details' => [$block('hive.invoice_details')],
                'body' => [$block('hive.lines')],
                'totals' => [$block('hive.totals')],
                'notes' => [$block('hive.payment_instructions'), $block('hive.payment_qr_code'), $block('hive.tax_note'), $block('hive.payment_details', [
                    'text' => [
                        'nl' => 'Betaald via iDEAL.',
                    ],
                ])],
                'footer' => [$block('hive.page_number')],
            ],
        ];
    }
}
