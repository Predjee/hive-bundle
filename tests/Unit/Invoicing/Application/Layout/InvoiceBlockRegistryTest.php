<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Layout;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

final class InvoiceBlockRegistryTest extends TestCase
{
    public function testABlockBecomesTheRuleItsSettingsDescribe(): void
    {
        $rule = self::registry()->rule('app.logo');

        self::assertNotNull($rule);
        self::assertTrue($rule->allows(InvoiceZone::HeaderLeft));
        self::assertFalse($rule->allows(InvoiceZone::Body));
        self::assertSame([], $rule->rejectedSettings([
            'size' => 'small',
            'grey' => false,
            'caption' => [
                'nl' => 'Logo',
            ],
        ]));
        self::assertSame(['size', 'grey', 'other'], $rule->rejectedSettings([
            'size' => 'huge',
            'grey' => 1,
            'other' => 'x',
        ]));
    }

    public function testOnlyRequiredBlocksAreRequired(): void
    {
        $required = self::registry()->required();

        self::assertSame(['app.lines'], array_map(static fn (\Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockRule $rule): string => $rule->block, $required));
        self::assertNull(self::registry()->rule('app.unknown'));
    }

    public function testASettingAnInvoiceCannotHoldFailsLoudly(): void
    {
        $registry = new InvoiceBlockRegistry(new ServiceLocator([
            'app.picture' => static fn (): InvoiceBlockInterface => self::block(false, static function (InvoiceBlockSettings $settings): void {
                $settings->image('picture', 'app.picture');
            }),
        ]));

        $this->expectExceptionMessage('"app.picture" has a setting "picture" of type "single_media_selection"');
        $registry->rule('app.picture');
    }

    private static function registry(): InvoiceBlockRegistry
    {
        return new InvoiceBlockRegistry(new ServiceLocator([
            'app.lines' => static fn (): InvoiceBlockInterface => self::block(true, static function (): void {
            }),
            'app.logo' => static fn (): InvoiceBlockInterface => self::block(false, static function (InvoiceBlockSettings $settings): void {
                $settings->singleSelect('size', 'app.size')->choices([
                    'small' => 'app.small',
                    'large' => 'app.large',
                ]);
                $settings->switch('grey', 'app.grey');
                $settings->textArea('caption', 'app.caption');
            }),
        ]));
    }

    /**
     * @param \Closure(InvoiceBlockSettings): void $settings
     */
    private static function block(bool $required, \Closure $settings): InvoiceBlockInterface
    {
        return new readonly class($required, $settings) implements InvoiceBlockInterface {
            /**
             * @param \Closure(InvoiceBlockSettings): void $settings
             */
            public function __construct(
                private bool $required,
                private \Closure $settings,
            ) {
            }

            #[\Override]
            public function label(): string
            {
                return 'app.block';
            }

            #[\Override]
            public function allowedZones(): array
            {
                return [InvoiceZone::HeaderLeft, InvoiceZone::HeaderRight];
            }

            #[\Override]
            public function isRequired(): bool
            {
                return $this->required;
            }

            #[\Override]
            public function unavailableReason(): ?string
            {
                return null;
            }

            #[\Override]
            public function settings(): InvoiceBlockSettings
            {
                $settings = new InvoiceBlockSettings();
                ($this->settings)($settings);

                return $settings;
            }

            #[\Override]
            public function template(): string
            {
                return 'block.html.twig';
            }

            #[\Override]
            public function estimatedHeight(InvoiceZone $zone, array $settings): int
            {
                return 10;
            }

            #[\Override]
            public function context(InvoiceView $invoice, array $settings): array
            {
                return [];
            }
        };
    }
}
