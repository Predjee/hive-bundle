<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockRule;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockSetting;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * A small set of blocks: two required ones and an optional one with settings.
 */
final class InvoiceLayoutFixtures
{
    /**
     * @param list<string> $without keys of blocks no longer registered
     */
    public static function catalog(array $without = []): InvoiceBlockCatalogInterface
    {
        $rules = array_filter([
            'hive.lines' => new InvoiceBlockRule('hive.lines', [InvoiceZone::Body], true),
            'hive.seller' => new InvoiceBlockRule('hive.seller', [InvoiceZone::HeaderLeft, InvoiceZone::HeaderRight, InvoiceZone::Footer], true),
            'hive.logo' => new InvoiceBlockRule('hive.logo', [InvoiceZone::HeaderLeft, InvoiceZone::HeaderRight], false, [
                InvoiceBlockSetting::choice('size', ['small', 'medium', 'large']),
                InvoiceBlockSetting::switch('grey'),
                InvoiceBlockSetting::text('caption'),
            ]),
        ], static fn (string $key): bool => ! \in_array($key, $without, true), \ARRAY_FILTER_USE_KEY);

        return new class($rules) implements InvoiceBlockCatalogInterface {
            /**
             * @param array<string, InvoiceBlockRule> $rules
             */
            public function __construct(
                private readonly array $rules,
            ) {
            }

            #[\Override]
            public function rule(string $block): ?InvoiceBlockRule
            {
                return $this->rules[$block] ?? null;
            }

            #[\Override]
            public function required(): array
            {
                return array_values(array_filter($this->rules, static fn (InvoiceBlockRule $rule): bool => $rule->required));
            }
        };
    }

    /**
     * @param array<string, mixed> $overrides
     */
    public static function definition(array $overrides = []): InvoiceLayoutDefinition
    {
        return InvoiceLayoutDefinition::fromArray(array_replace(self::definitionArray(), $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    public static function definitionArray(): array
    {
        return [
            'bodyMode' => 'every_line',
            'style' => [
                'accentColor' => '#B45309',
                'font' => 'sans',
                'footerText' => [
                    'en' => 'Thank you!',
                    'nl' => 'Bedankt!',
                ],
            ],
            'zones' => [
                'header_left' => [[
                    'block' => 'hive.logo',
                    'settings' => [
                        'size' => 'medium',
                    ],
                ]],
                'header_right' => [[
                    'block' => 'hive.seller',
                    'settings' => [],
                ]],
                'body' => [[
                    'block' => 'hive.lines',
                    'settings' => [],
                ]],
            ],
        ];
    }
}
