<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups\Condition;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Crm\Application\Groups\ContactFactsInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupConditionInterface;
use Yiggle\Hive\Crm\Application\Groups\GroupValues;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shop\Application\Order\SoldItemsInterface;

/**
 * Bought something, or one of the chosen products, and for how much.
 *
 * @internal
 */
final readonly class Bought implements GroupConditionInterface
{
    private const string WHAT = 'groupBought';

    private const string PRODUCTS = 'groupProducts';

    private const string WITHIN = 'groupBoughtWithin';

    private const string SPENT = 'groupSpent';

    private const string NOT_ASKED = 'not_asked';

    private const string ANYTHING = 'anything';

    private const string CHOSEN = 'products';

    public function __construct(
        private ContactFactsInterface $facts,
        private MergedContacts $merged,
        private ClockInterface $clock,
        private ?OrdersOfSubmissionsInterface $orders = null,
        private ?SoldItemsInterface $items = null,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'crm.bought';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::WHAT, self::PRODUCTS, self::WITHIN, self::SPENT];
    }

    #[\Override]
    public function position(): int
    {
        return 200;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return $this->orders !== null;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.crm.group.bought.title');
        $section->singleSelect(self::WHAT, 'yiggle_hive.crm.group.bought.what')->colspan(12)->defaultValue(self::NOT_ASKED)->choices([
            self::NOT_ASKED => 'yiggle_hive.crm.group.bought.not_asked',
            self::ANYTHING => 'yiggle_hive.crm.group.bought.anything',
            ...($this->items === null ? [] : [
                self::CHOSEN => 'yiggle_hive.crm.group.bought.chosen',
            ]),
        ]);
        if ($this->items !== null) {
            $section->field(self::PRODUCTS, SoldItemsInterface::SELECTION, 'yiggle_hive.crm.group.bought.products')
                ->visibleIf(\sprintf('%s == "%s"', self::WHAT, self::CHOSEN));
        }
        $asked = \sprintf('%1$s == "%2$s" || %1$s == "%3$s"', self::WHAT, self::ANYTHING, self::CHOSEN);
        $section->number(self::WITHIN, 'yiggle_hive.crm.group.bought.within')->colspan(6)->param('min', 1)->help('yiggle_hive.crm.group.bought.within_info')->visibleIf($asked);
        $section->number(self::SPENT, 'yiggle_hive.crm.group.bought.spent')->colspan(6)->param('min', 1)->help('yiggle_hive.crm.group.bought.spent_info')->visibleIf($asked);
    }

    #[\Override]
    public function contactsThatMeet(array $values, ?array $among): ?array
    {
        $what = $values[self::WHAT] ?? self::NOT_ASKED;
        if (! \in_array($what, [self::ANYTHING, self::CHOSEN], true)) {
            return null;
        }
        $items = $what === self::CHOSEN ? $this->items?->referencesOf(GroupValues::ids($values[self::PRODUCTS] ?? null)) ?? [] : null;
        // Products were asked for and none was chosen, or they are gone.
        $rows = $items === [] ? [] : $this->facts->whatWasBought(GroupValues::since($values[self::WITHIN] ?? null, $this->clock), $items, $among);
        $spent = $values[self::SPENT] ?? null;

        return is_numeric($spent) && $spent > 0 ? $this->whoSpent($rows, (float) $spent) : array_column($rows, 'contact');
    }

    /**
     * Added up per person first, so two contacts of one person count together.
     *
     * @param list<array{contact: string, currency: string, minor: int}> $rows
     *
     * @return list<string>
     */
    private function whoSpent(array $rows, float $atLeast): array
    {
        $heads = $this->merged->headsOf(array_column($rows, 'contact'));
        $spent = [];
        foreach ($rows as $row) {
            $head = $heads[$row['contact']];
            $spent[$head][$row['currency']] = ($spent[$head][$row['currency']] ?? 0) + $row['minor'];
        }

        return array_map(strval(...), array_keys(array_filter($spent, static fn (array $perCurrency): bool => array_any(
            $perCurrency,
            static fn (int $minor, string $currency): bool => (float) Currency::of($currency)->toDecimal($minor) >= $atLeast,
        ))));
    }
}
