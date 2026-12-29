<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Application\OptionSource;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tests\Fixtures\Extension\WorkshopOptionSource;

final class OptionSourceRegistryTest extends TestCase
{
    public function testAFieldWithASourceGetsItsOptionsAndNeverStoresItsOwn(): void
    {
        $field = $this->field([
            'optionSource' => 'workshops',
            'options' => [[
                'value' => 'free',
                'label' => 'Free',
            ]],
        ]);

        $this->registry([
            'workshops' => new WorkshopOptionSource(),
        ])->applyTo($field);

        self::assertSame([[
            'type' => 'option',
            'label' => 'Morning <b>session</b>',
            'value' => 'morning',
            'price' => '25.00',
            'priceMinor' => 2500,
            'taxCategory' => 'reduced',
            'supplyKind' => null,
            'itemReference' => 'workshop:morning',
            'soldOut' => false,
            'offered' => true,
            'hint' => null,
            'image' => null,
            'surcharge' => false,
            'description' => null,
            'day' => null,
            'shortLabel' => null,
            'left' => null,
            'fromMinor' => null,
            'onTop' => false,
        ], [
            'type' => 'option',
            'label' => 'Evening session',
            'value' => 'evening',
            'price' => '30.00',
            'priceMinor' => 3000,
            'taxCategory' => null,
            'supplyKind' => null,
            'itemReference' => 'workshop:evening',
            'soldOut' => false,
            'offered' => true,
            'hint' => null,
            'image' => null,
            'surcharge' => false,
            'description' => null,
            'day' => null,
            'shortLabel' => null,
            'left' => null,
            'fromMinor' => null,
            'onTop' => false,
        ]], $field->getConfig()['options']);
        self::assertSame('workshops', $field->getConfig()['optionSource']);
    }

    public function testASourceWithManyListsIsChosenPerList(): void
    {
        $registry = $this->registry([
            'plants' => new class() implements OptionListsInterface {
                #[\Override]
                public function lists(string $locale): array
                {
                    return [
                        'trees' => 'Trees (' . $locale . ')',
                    ];
                }

                #[\Override]
                public function options(string $list, OptionRequest $request): array
                {
                    return $list === 'trees' ? [new SourceOption('oak', 'Oak', 900)->soldOut()] : [];
                }

                #[\Override]
                public function pricesIncludeTax(): bool
                {
                    return false;
                }
            },
            'workshops' => new WorkshopOptionSource(),
        ]);
        $field = $this->field([
            'optionSource' => 'plants:trees',
        ]);
        $registry->applyTo($field);

        self::assertSame([
            'plants:trees' => 'Trees (nl)',
            'workshops' => 'Workshops',
        ], $registry->labels('nl'));
        self::assertTrue($registry->has('plants:trees'));
        self::assertFalse($registry->has('plants:shrubs'));
        self::assertFalse($registry->has('plants'));
        self::assertFalse($registry->has('workshops:morning'));
        $config = $field->getConfig();
        self::assertTrue($config['pricesExcludeTax']);
        self::assertSame([['oak', true]], array_map(static fn (array $option): array => [$option['value'], $option['soldOut']], FieldConfig::of($config)->options()));
    }

    public function testAnUnknownSourceOffersNothing(): void
    {
        $field = $this->field([
            'optionSource' => 'uninstalled',
        ]);

        $this->registry([])->applyTo($field);

        self::assertSame([], $field->getConfig()['options']);
    }

    /**
     * @param list<mixed> $options
     */
    #[DataProvider('misbehavingSources')]
    public function testAMisbehavingSourceOffersNothing(array $options): void
    {
        $source = new readonly class($options) implements OptionSourceInterface {
            /**
             * @param list<mixed> $options
             */
            public function __construct(
                private array $options,
            ) {
            }

            public function label(): string
            {
                return 'Broken';
            }

            public function options(): array
            {
                return $this->options;
            }
        };

        self::assertSame([], $this->registry([
            'broken' => $source,
        ])->options('broken'));
    }

    /**
     * @return iterable<string, array{list<mixed>}>
     */
    public static function misbehavingSources(): iterable
    {
        yield 'a value twice' => [[new SourceOption('a', 'A'), new SourceOption('a', 'Another A')]];
        yield 'not a source option' => [[[
            'value' => 'a',
            'label' => 'A',
        ]]];
    }

    public function testASourceThatFailsOffersNothing(): void
    {
        $source = new class() implements OptionSourceInterface {
            public function label(): string
            {
                return 'Down';
            }

            public function options(): array
            {
                throw new \RuntimeException('Catalogue is down');
            }
        };

        self::assertSame([], $this->registry([
            'down' => $source,
        ])->options('down'));
    }

    public function testTheOptionsAreReadOncePerRequest(): void
    {
        $source = new class() implements OptionSourceInterface {
            public int $reads = 0;

            public function label(): string
            {
                return 'Counted';
            }

            public function options(): array
            {
                ++$this->reads;

                return [new SourceOption('a', 'A')];
            }
        };
        $registry = $this->registry([
            'counted' => $source,
        ]);

        $registry->options('counted');
        $registry->options('counted');
        self::assertSame(1, $source->reads);

        $registry->reset();
        $registry->options('counted');
        self::assertSame(2, $source->reads);
    }

    /**
     * @param array{0: string, 1: string, 2?: int, 3?: ?TaxCategory, 4?: ?string} $arguments
     */
    #[DataProvider('invalidOptions')]
    public function testAnInvalidOptionCannotBeMade(array $arguments): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SourceOption(...$arguments);
    }

    /**
     * @return iterable<string, array{array{0: string, 1: string, 2?: int, 3?: ?TaxCategory, 4?: ?string}}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'negative price' => [['a', 'A', -1]];
        yield 'empty value' => [[' ', 'A']];
        yield 'empty label' => [['a', '']];
        yield 'control character in the label' => [['a', "A\nB"]];
        yield 'long item reference' => [['a', 'A', 0, null, str_repeat('x', 256)]];
    }

    /**
     * @param array<string, mixed> $config
     */
    private function field(array $config, string $type = CoreFieldType::CHOICE_WITH_PRICE): Field
    {
        $field = new Field();
        $field->changeType($type);
        $field->configure($config);

        return $field;
    }

    /**
     * @param array<string, OptionSourceInterface|OptionListsInterface> $sources
     */
    private function registry(array $sources): OptionSourceRegistry
    {
        return new OptionSourceRegistry(new ServiceLocator(array_map(static fn (OptionSourceInterface|OptionListsInterface $source): \Closure => static fn (): OptionSourceInterface|OptionListsInterface => $source, $sources)));
    }
}
