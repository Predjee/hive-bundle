<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Mate;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Attribute\MateTool;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Yiggle\Hive\Mate\ApiTools;
use Yiggle\Hive\Mate\DecisionsTools;
use Yiggle\Hive\Mate\DocsTools;
use Yiggle\Hive\Mate\ProjectTools;

/**
 * What a coding agent is told has to be true: tools a skill names exist, and so do its pages, types and commands.
 */
final class MateExtensionTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private const array TOOLS = [ProjectTools::class, DocsTools::class, ApiTools::class, DecisionsTools::class];

    /**
     * @return iterable<string, array{string}>
     */
    public static function skills(): iterable
    {
        foreach (glob(self::ROOT . '/mate/skills/*/SKILL.md') ?: [] as $file) {
            yield basename(\dirname($file)) => [(string) file_get_contents($file)];
        }
    }

    #[DataProvider('skills')]
    public function testASkillNamesOnlyWhatIsThere(string $skill): void
    {
        preg_match_all('/\bhive-(?:check|project|docs|api|decisions-)[\w-]*/', $skill, $tools);
        self::assertSame([], array_values(array_diff($tools[0], self::toolNames())), 'Tools');

        preg_match_all('~\b(?:user|developer)/[\w/-]+\.md~', $skill, $pages);
        foreach ($pages[0] as $page) {
            self::assertFileExists(self::ROOT . '/docs/' . $page);
        }

        preg_match_all('/`(\w+Interface)`/', $skill, $types);
        foreach ($types[1] as $type) {
            self::assertStringContainsString('interface ' . $type, self::tools(ApiTools::class)->read($type)['code']);
        }
    }

    public function testEveryToolIsExplainedInASkill(): void
    {
        $skills = implode("\n", array_column(iterator_to_array(self::skills()), 0));

        foreach (self::toolNames() as $tool) {
            self::assertStringContainsString($tool, $skills);
        }
    }

    public function testTheDocumentationIsSearchedAndRead(): void
    {
        $docs = self::tools(DocsTools::class);

        $sections = $docs->search('field type')['sections'];
        self::assertContains('developer/extending/field-types.md', array_column($sections, 'page'));
        self::assertLessThanOrEqual(8, \count($sections));

        $first = $sections[0];
        self::assertStringContainsString(rtrim(mb_substr($first['excerpt'], 0, 40)), $docs->read($first['page'], $first['heading'])['text']);
        self::assertSame([], $docs->search('zzzzzz')['sections']);
        self::assertSame([], $docs->search('')['sections']);
        self::assertSame('user/returns.md', $docs->search('return label')['sections'][0]['page']);
    }

    public function testOnlyPagesOfTheDocumentationAreRead(): void
    {
        $this->expectExceptionMessage('There is no page');

        self::tools(DocsTools::class)->read('../composer.json');
    }

    public function testATypeForProjectsIsFoundByWhatItDoes(): void
    {
        $found = self::tools(ApiTools::class)->search('connected stock')['types'];

        self::assertContains('ConnectedStockInterface', array_column($found, 'name'));
        foreach ($found as $type) {
            self::assertNotSame('', $type['says'], $type['class']);
        }
    }

    public function testAnInternalTypeIsRefused(): void
    {
        $this->expectExceptionMessage('is not a type a project may build on');

        self::tools(ApiTools::class)->read('OneTransaction');
    }

    public function testTheDocumentationComesWithThePackage(): void
    {
        $left = (string) file_get_contents(self::ROOT . '/.gitattributes');

        self::assertDoesNotMatchRegularExpression('~^/(docs|docs/user|docs/developer|mate) export-ignore~m', $left);
    }

    /**
     * @return list<string>
     */
    private static function toolNames(): array
    {
        $names = [];
        foreach (self::TOOLS as $class) {
            foreach (new \ReflectionClass($class)->getMethods() as $method) {
                foreach ($method->getAttributes(MateTool::class) as $tool) {
                    $names[] = $tool->newInstance()->name;
                }
            }
        }

        return $names;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function tools(string $class): object
    {
        $container = new ContainerBuilder();
        $container->setParameter('mate.root_dir', self::ROOT);
        new PhpFileLoader($container, new FileLocator(self::ROOT . '/mate'))->load('config.php');
        $container->compile();

        $tools = $container->get($class);
        self::assertInstanceOf($class, $tools);

        return $tools;
    }
}
