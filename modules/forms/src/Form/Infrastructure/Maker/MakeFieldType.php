<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Maker;

use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Bundle\MakerBundle\Str;
use Symfony\Bundle\MakerBundle\Util\ClassNameDetails;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;

/**
 * @internal Registered only when symfony/maker-bundle is installed.
 */
final class MakeFieldType extends AbstractMaker
{
    private const string SKELETON = __DIR__ . '/../../../../config/skeleton/';

    private const string LOCALE_OPTION = 'locale';

    /**
     * The language code becomes part of a file name.
     */
    private const string LOCALE_PATTERN = '/^[a-z]{2,3}(?:[_-][A-Za-z0-9]{2,8})*$/';

    /**
     * @param list<string> $adminLocales the languages of the Sulu admin, or the enabled locales without Sulu
     */
    public function __construct(
        private readonly FieldTypeRegistryInterface $types,
        private readonly array $adminLocales = [],
    ) {
    }

    #[\Override]
    public static function getCommandName(): string
    {
        return 'make:hive-field-type';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Yiggle Hive field type: handler, admin translations and a test.';
    }

    #[\Override]
    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument('name', InputArgument::OPTIONAL, 'Name of the field type (e.g. <fg=yellow>MemberCard</>)');
        $command->addOption(self::LOCALE_OPTION, null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Admin language to write the label for; repeat it for more. Default: the languages of the Sulu admin.');
    }

    #[\Override]
    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    #[\Override]
    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $name = (string) $input->getArgument('name');
        $handler = $generator->createClassNameDetails($name, 'HiveForm\\FieldType\\', 'FieldTypeHandler');
        $key = Str::asSnakeCase(Str::removeSuffix($handler->getShortName(), 'FieldTypeHandler'));
        $this->types->has($key) && throw new RuntimeCommandException(\sprintf('There is a field type "%s" already. The key is stored with every answer, so give yours a name of its own.', $key));
        $label = ucfirst(str_replace('_', ' ', $key));
        $locales = $this->locales($input);

        $generator->generateClass($handler->getFullName(), self::SKELETON . 'FieldTypeHandler.tpl.php', [
            'key' => $key,
        ]);

        $this->generateTest($generator, $handler, $key);
        $snippets = $this->translations($generator, $key, $label, $locales);

        $generator->writeChanges();
        $this->writeSuccessMessage($io);
        foreach ($snippets as $path => $snippet) {
            $io->text(\sprintf('Add the field type label to <info>%s</info>:', $path));
            $io->writeln($snippet);
        }

        $io->text([
            \sprintf('The label is <info>%s</info> in %s; translate it where needed.', $label, implode(', ', $locales)),
            'Next: build the Symfony form options in <info>buildSymfonyOptions()</info> and the admin settings in <info>getSuluProperties()</info>.',
            'Rebuild nothing: the admin picks up the new type from its metadata.',
        ]);
    }

    private function generateTest(Generator $generator, ClassNameDetails $handler, string $key): void
    {
        $test = $generator->createClassNameDetails($handler->getShortName() . 'Test', 'Tests\\HiveForm\\FieldType\\');
        $generator->generateFile(
            'tests/HiveForm/FieldType/' . $test->getShortName() . '.php',
            self::SKELETON . 'FieldTypeHandlerTest.tpl.php',
            [
                'namespace' => Str::getNamespace($test->getFullName()),
                'class_name' => $test->getShortName(),
                'handler_class' => $handler->getFullName(),
                'handler_short' => $handler->getShortName(),
                'key' => $key,
            ],
        );
    }

    /**
     * A host's existing translation file is never overwritten; its snippet is shown instead.
     *
     * @param list<string> $locales
     * @return array<string, string> the snippets to add by hand, by path
     */
    private function translations(Generator $generator, string $key, string $label, array $locales): array
    {
        $snippets = [];
        foreach ($locales as $locale) {
            $snippet = \sprintf("yiggle_hive:\n  form:\n    field:\n      type:\n        %s: \"%s\"\n", $key, $label);
            $path = \sprintf('translations/admin.%s.yaml', $locale);
            if (is_file($generator->getRootDirectory() . '/' . $path)) {
                $snippets[$path] = $snippet;
            } else {
                $generator->dumpFile($path, $snippet);
            }
        }

        return $snippets;
    }

    /**
     * @return list<string>
     */
    private function locales(InputInterface $input): array
    {
        $chosen = $input->getOption(self::LOCALE_OPTION);
        $locales = array_values(array_unique(\is_array($chosen) && $chosen !== [] ? array_map(strval(...), $chosen) : $this->adminLocales));
        if ($locales === []) {
            throw new RuntimeCommandException('No admin languages are configured; name one with --locale.');
        }
        foreach ($locales as $locale) {
            if (preg_match(self::LOCALE_PATTERN, $locale) !== 1) {
                throw new RuntimeCommandException(\sprintf('"%s" is not a language code such as "en" or "de_CH".', $locale));
            }
        }

        return $locales;
    }
}
