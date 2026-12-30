<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Mate;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Mate\Decisions;
use Yiggle\Hive\Mate\DecisionsTools;
use Yiggle\Hive\Mate\NamesInCode;

final class DecisionsToolsTest extends TestCase
{
    private const string GOOD = <<<'MD'
        # ADR 001: Tickets are counted

        ## Status

        Accepted (2026-12-30).

        ## Context

        `OldCounter` lost some.

        ## Decision

        `TicketCounter::count()` counts them, see `src/TicketCounter.php` and `app.<name>.limit`.

        ## Consequences

        It is slower.

        ## Alternatives considered

        - **`Guessing`.** Rejected.

        ## Affected contexts

        All.

        ## Enforcement

        `TicketCounterTest`.

        MD;

    private const string INDEX = "| [001](001-tickets.md) | Tickets are counted | Accepted | all |\n";

    private string $project;

    #[\Override]
    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/hive-decisions-' . bin2hex(random_bytes(6));
        new Filesystem()->dumpFile($this->project . '/src/TicketCounter.php', '<?php final class TicketCounter { public function count(): int { return 1; } }');
        new Filesystem()->dumpFile($this->project . '/tests/TicketCounterTest.php', '<?php final class TicketCounterTest {}');
        new Filesystem()->dumpFile($this->project . '/vendor/a/b.php', '<?php final class SomebodyElses {}');
    }

    #[\Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->project);
    }

    public function testAGoodOneHasNoProblems(): void
    {
        self::assertSame([], $this->problems(self::GOOD));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function mistakes(): iterable
    {
        yield 'no date' => ['Accepted (2026-12-30).', 'Accepted', 'Status has to start with'];
        yield 'another number' => ['# ADR 001:', '# ADR 002:', 'It has to start with "# ADR 001: "'];
        yield 'an empty part' => ['It is slower.', '', '"## Consequences" is missing or empty.'];
        yield 'nothing it was chosen over' => ["## Alternatives considered\n\n- **`Guessing`.** Rejected.\n\n", '', '"## Alternatives considered" is missing or empty.'];
        yield 'a class that is gone' => ['`TicketCounter::count()`', '`OldCounter::count()`', 'It names `OldCounter::count()`, which is not in the code.'];
        yield 'a class of a package' => ['`TicketCounter::count()`', '`SomebodyElses`', 'It names `SomebodyElses`'];
        yield 'a file that moved' => ['`src/TicketCounter.php`', '`lib/OldCounter.php`', 'It names `lib/OldCounter.php`'];
        yield 'a test that is gone' => ['`TicketCounterTest`', '`OldCounterTest`', 'It names `OldCounterTest`'];
        yield 'nothing that guards it' => ['`TicketCounterTest`.', 'We pay attention.', 'Enforcement has to name what fails'];
        yield 'a link to nowhere' => ['It is slower.', 'It is slower ([why](002-why.md)).', 'It links to 002-why.md, which is not there.'];
        yield 'replaced by nothing' => ['Accepted (2026-12-30).', 'Superseded (2026-12-30).', 'Status has to link to the ADR that supersedes it.'];
    }

    #[DataProvider('mistakes')]
    public function testItSaysWhatIsWrong(string $right, string $wrong, string $says): void
    {
        self::assertStringContainsString($says, implode("\n", $this->problems(str_replace($right, $wrong, self::GOOD))));
    }

    public function testAReplacedOneMayNameWhatIsGone(): void
    {
        $replaced = str_replace(['Accepted (2026-12-30).', '`TicketCounter::count()`'], ['Superseded by [ADR 002](002-other.md) (2026-12-30).', '`OldCounter`'], self::GOOD);

        self::assertSame([], $this->problems($replaced));
    }

    public function testTheIndexHasToHaveIt(): void
    {
        new Filesystem()->dumpFile($this->project . '/docs/adr/001-tickets.md', self::GOOD);
        new Filesystem()->dumpFile($this->project . '/docs/adr/README.md', str_replace('Accepted', 'Proposed', self::INDEX));

        self::assertSame(['index', 'index'], array_column($this->tools()->check()['problems'], 'decision'));
    }

    public function testAProjectWithoutDecisionsHearsSo(): void
    {
        self::assertSame(0, $this->tools()->check()['checked']);
    }

    public function testANumberThatIsNotThere(): void
    {
        new Filesystem()->dumpFile($this->project . '/docs/adr/001-tickets.md', self::GOOD);

        $this->expectExceptionMessage('There is no decision "009" in docs/adr. The last one is 001.');
        $this->tools()->check('009');
    }

    /**
     * @return list<string>
     */
    private function problems(string $decision): array
    {
        new Filesystem()->dumpFile($this->project . '/docs/adr/001-tickets.md', $decision);
        new Filesystem()->dumpFile($this->project . '/docs/adr/README.md', self::INDEX);

        return array_column($this->tools()->check('001')['problems'], 'problem');
    }

    private function tools(): DecisionsTools
    {
        return new DecisionsTools(new Decisions($this->project . '/docs/adr', new NamesInCode($this->project)));
    }
}
