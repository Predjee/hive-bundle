<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Completion\CompletionInput;
use Symfony\Component\Console\Completion\CompletionSuggestions;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Shared\Infrastructure\Template\BundleTemplates;
use Yiggle\Hive\Shared\Infrastructure\Template\SiteTemplates;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateOverride;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateSource;

/**
 * @internal
 */
#[AsCommand(
    name: 'yiggle:hive:template',
    description: 'List the templates and their blocks, or start overriding one in your site.',
    help: <<<'HELP'
        Puts an override in <info>templates/bundles/YiggleHiveBundle</info> with only the block you want to change, so the
        rest keeps following the bundle.

          <info>php %command.full_name%</info>                                          every template and its blocks
          <info>php %command.full_name% shop/_cart_line</info>                          asks which block
          <info>php %command.full_name% shop/_cart_line --block=cart_line_name</info>   that block; repeat for more
          <info>php %command.full_name% shop/_cart_line --whole</info>                  a copy of everything
          <info>php %command.full_name% shop/_cart_line --accept</info>                 after an update: you compared it

        It never changes a block that is already in your override. <info>yiggle:hive:check</info> tells after an update
        which originals changed.
        HELP,
)]
final class TemplateCommand extends Command
{
    public function __construct(
        private readonly BundleTemplates $originals,
        private readonly SiteTemplates $overrides,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::OPTIONAL, 'The template, such as shop/_cart_line; or a part of names to list.');
        $this->addOption('block', 'b', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'The block to override.');
        $this->addOption('whole', null, InputOption::VALUE_NONE, 'Copy the whole template.');
        $this->addOption('accept', null, InputOption::VALUE_NONE, 'Compare with the originals as they are now.');
    }

    #[\Override]
    public function complete(CompletionInput $input, CompletionSuggestions $suggestions): void
    {
        $name = $input->getArgument('name');
        if ($input->mustSuggestArgumentValuesFor('name')) {
            $suggestions->suggestValues($this->originals->names());
        } elseif ($input->mustSuggestOptionValuesFor('block') && \is_string($name)) {
            $suggestions->suggestValues($this->blocksOf($name));
        }
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $typed = $input->getArgument('name');
        $name = \is_string($typed) ? $this->originals->nameOf($typed) : null;
        $original = $name === null ? null : $this->originals->find($name);
        if ($name === null || $original === null) {
            return $this->list($io, \is_string($typed) ? $typed : '');
        }

        return $input->getOption('accept') === true
            ? $this->accept($io, $name, $original)
            : $this->override($io, $input, $name, $original);
    }

    private function list(SymfonyStyle $io, string $part): int
    {
        $overridden = array_map(static fn (TemplateOverride $override): string => $override->name, $this->overrides->all());
        $rows = [];
        foreach (array_filter($this->originals->names(), static fn (string $name): bool => $part === '' || str_contains($name, $part)) as $name) {
            $rows[] = [$name, wordwrap(implode(', ', $this->blocksOf($name)), 70), \in_array($name, $overridden, true) ? 'yes' : ''];
        }
        if ($rows === []) {
            $io->error(\sprintf('No template has "%s" in its name.', $part));

            return Command::FAILURE;
        }
        $io->table(['Template', 'Blocks', 'Overridden'], $rows);

        return Command::SUCCESS;
    }

    private function accept(SymfonyStyle $io, string $name, TemplateSource $original): int
    {
        $override = $this->overrides->find($name);
        if ($override === null) {
            $io->error(\sprintf('Your site does not override "%s".', $name));

            return Command::FAILURE;
        }
        $this->overrides->save($override->accepted($original));
        $io->success(\sprintf('"%s" is compared with the original as it is now.', $name));

        return Command::SUCCESS;
    }

    private function override(SymfonyStyle $io, InputInterface $input, string $name, TemplateSource $original): int
    {
        $override = $this->overrides->find($name);
        $whole = $input->getOption('whole') === true || $original->blocks === [];
        if ($override !== null && ($whole || $override->replacesAll())) {
            $io->error(\sprintf('Your site already overrides "%s"; it is left as it is.', $name));

            return Command::FAILURE;
        }
        $blocks = $whole ? [] : $this->chosenBlocks($io, $input, $original);
        if ($blocks === null) {
            $io->error(\sprintf('Choose from the blocks of "%s": %s.', $name, implode(', ', $this->blocksOf($name))));

            return Command::FAILURE;
        }
        $override ??= TemplateOverride::start($name, $original, $whole);
        foreach (array_diff($blocks, array_keys($override->source->blocks)) as $block) {
            $override = $override->withBlock($block, $original);
        }
        $io->success(\sprintf('Edit %s. Clear the cache if it is the first override of your site.', $this->overrides->save($override)));

        return Command::SUCCESS;
    }

    /**
     * @return non-empty-list<string>|null null without a choice, or with a block the template does not have
     */
    private function chosenBlocks(SymfonyStyle $io, InputInterface $input, TemplateSource $original): ?array
    {
        $known = array_map(strval(...), array_keys($original->blocks));
        /** @var list<string> $blocks */
        $blocks = $input->getOption('block');
        if ($blocks === [] && $input->isInteractive()) {
            $chosen = $io->choice('Which block do you want to change?', $known);
            $blocks = \is_string($chosen) ? [$chosen] : [];
        }

        return $blocks === [] || array_diff($blocks, $known) !== [] ? null : $blocks;
    }

    /**
     * @return list<string>
     */
    private function blocksOf(string $typed): array
    {
        $name = $this->originals->nameOf($typed);

        return $name === null ? [] : array_map(strval(...), array_keys($this->originals->find($name)->blocks ?? []));
    }
}
