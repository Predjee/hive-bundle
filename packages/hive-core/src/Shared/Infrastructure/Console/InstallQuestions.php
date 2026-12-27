<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallChoices;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;
use Yiggle\Hive\Shared\Infrastructure\Install\OwnChoice;

/**
 * What the site uses, from the command's options or asked one by one.
 *
 * @internal
 */
final readonly class InstallQuestions
{
    public const string PAYMENTS = 'payments';

    public const string NO_FORMS = 'no-forms';

    public function __construct(
        private InstallChoices $choices,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function fromOptions(InputInterface $input): ?InstallPlan
    {
        $given = array_filter(InstallBlock::cases(), static fn (InstallBlock $block): bool => \is_string($input->getOption($block->value)));
        $withoutForms = $input->getOption(self::NO_FORMS) === true;
        if ($given === [] && ! $withoutForms && $input->getOption(self::PAYMENTS) !== true) {
            return null;
        }
        $choices = array_map(fn (InstallBlock $block): InstallChoiceInterface => $this->choices->get($block, self::text($input, $block)), array_values($given));

        return InstallPlan::of($input->getOption(self::PAYMENTS) === true, $choices, ! $withoutForms);
    }

    public function ask(SymfonyStyle $io): InstallPlan
    {
        $io->section('What will this site use?');
        $io->text('Each part can be switched on or off later too.');
        $chosen = [$this->choose($io, InstallBlock::Pim)];
        if ($chosen[0]->key() !== OwnChoice::NONE) {
            $chosen[] = $this->choose($io, InstallBlock::Shop);
        }
        $ownShop = isset(end($chosen)->configuration()['shop']);
        $chosen[] = $this->choose($io, InstallBlock::Warehouse, isset($chosen[0]->configuration()['catalog']) ? [] : [OwnChoice::PLACES]);
        $hasMore = array_any($chosen, static fn (InstallChoiceInterface $choice): bool => $choice->key() !== OwnChoice::NONE);
        if ($hasMore && ! $ownShop && ! $io->confirm('Will the site have forms, such as a contact form?')) {
            return InstallPlan::of(false, $chosen, false);
        }
        $payments = $ownShop || $io->confirm('Do forms take payments, such as for a course or a ticket?', false);

        $chosen[] = $this->choose($io, InstallBlock::Crm);

        return InstallPlan::of($payments, $chosen);
    }

    /**
     * @param list<string> $without answers that do not go with an earlier one
     */
    private function choose(SymfonyStyle $io, InstallBlock $block, array $without = []): InstallChoiceInterface
    {
        $labels = array_map(static fn (InstallChoiceInterface $choice): string => $choice->label(), array_diff_key($this->choices->for($block), array_flip($without)));
        $key = $io->choice($block->question(), $labels, OwnChoice::NONE);

        return $this->choices->get($block, \is_string($key) ? $key : OwnChoice::NONE);
    }

    private static function text(InputInterface $input, InstallBlock $block): string
    {
        $value = $input->getOption($block->value);

        return \is_string($value) ? $value : '';
    }
}
