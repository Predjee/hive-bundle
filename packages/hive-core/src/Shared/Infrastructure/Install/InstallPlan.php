<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallQuestions;

/**
 * What the answers come down to together: the configuration, and what is left to do.
 *
 * @internal
 */
final readonly class InstallPlan
{
    /**
     * @param array<string, mixed> $configuration under `yiggle_hive`
     * @param list<string>         $nextSteps
     * @param list<string>         $also          slices that are on without an option
     * @param list<string>         $answers       as options of the command
     */
    private function __construct(
        public array $configuration,
        public array $nextSteps,
        private array $also,
        public array $answers,
    ) {
    }

    /**
     * @return list<string> the composer packages it needs that are not there
     */
    public function missingPackages(): array
    {
        $on = array_filter(array_keys($this->configuration), fn (string $slice): bool => self::isOn($this->configuration, $slice));

        return Packages::missing(array_values(array_unique([...$this->also, ...$on])));
    }

    /**
     * @param list<InstallChoiceInterface> $choices
     *
     * @throws \InvalidArgumentException when the answers do not go together
     */
    public static function of(bool $payments, array $choices, bool $forms = true): self
    {
        $configuration = [
            // A site without the package has no such option.
            ...($forms || ! Packages::has('forms') ? [] : [
                'forms' => [
                    'enabled' => false,
                ],
            ]),
            ...($payments ? [
                'commerce' => [
                    'enabled' => true,
                ],
            ] : []),
        ];
        $steps = $payments ? ['Set YIGGLE_HIVE_MOLLIE_API_KEY in .env.local to take payments through Mollie, and fill in Hive settings > Business settings'] : [];
        foreach ($choices as $choice) {
            $configuration = array_replace_recursive($configuration, $choice->configuration());
            $steps = [...$steps, ...$choice->nextSteps()];
        }
        self::check($configuration, $forms);

        return new self($configuration, $steps, $forms ? ['forms'] : [], [
            ...($payments ? ['--' . InstallQuestions::PAYMENTS] : []),
            ...($forms ? [] : ['--' . InstallQuestions::NO_FORMS]),
            ...array_map(static fn (InstallChoiceInterface $choice): string => '--' . $choice->block()->value . '=' . $choice->key(), $choices),
        ]);
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private static function check(array $configuration, bool $forms): void
    {
        if (! $forms && array_any(['commerce', 'shop', 'crm'], static fn (string $slice): bool => self::isOn($configuration, $slice))) {
            throw new \InvalidArgumentException('Payments, a shop and contacts work with forms: leave out --no-forms.');
        }
        if (self::isOn($configuration, 'shop') && ! self::isOn($configuration, 'catalog')) {
            throw new \InvalidArgumentException('The bundle\'s shop sells what is in its catalogue: choose where you keep your products too, such as --pim=own.');
        }
        if (self::isOn($configuration, 'warehouse') && ! self::isOn($configuration, 'catalog')) {
            throw new \InvalidArgumentException('A warehouse keeps where the products of the catalogue lie: choose --pim too, or --warehouse=picking for orders alone.');
        }
        if (self::isOn($configuration, 'shop') && ! self::isOn($configuration, 'commerce')) {
            throw new \InvalidArgumentException('A shop takes payments: add --payments.');
        }
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private static function isOn(array $configuration, string $slice): bool
    {
        return \is_array($configuration[$slice] ?? null) && ($configuration[$slice]['enabled'] ?? false) === true;
    }
}
