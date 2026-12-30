<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\Component\Finder\Finder;

/**
 * The architecture decisions of a project in `docs/adr`, and what is wrong with them. The test of the bundle and the tool for an agent both ask here.
 *
 * @internal
 */
final readonly class Decisions
{
    private const string INDEX = 'README.md';

    public function __construct(
        private string $directory,
        private NamesInCode $code,
    ) {
    }

    /**
     * @return array<string, Decision> by number
     */
    public function all(): array
    {
        $decisions = [];
        if (is_dir($this->directory)) {
            foreach (Finder::create()->files()->in($this->directory)->depth(0)->name('/^\d{3}-.*\.md$/')->sortByName() as $file) {
                $decisions[substr($file->getBasename(), 0, 3)] = new Decision($file->getBasename(), $file->getContents());
            }
        }

        return $decisions;
    }

    /**
     * @return list<string>
     */
    public function problemsOf(Decision $decision): array
    {
        $problems = $decision->problemsOfForm();
        if (! $decision->holds()) {
            return $problems;
        }
        foreach ($decision->names() as $name) {
            if (! $this->code->has($name)) {
                $problems[] = \sprintf('It names `%s`, which is not in the code. Say what is there now, or describe it in words.', $name);
            }
        }
        if (! $decision->saysWhatGuardsIt()) {
            $problems[] = 'Enforcement has to name what fails when this is broken: a test, a rule, a job in CI, or a review with the reason.';
        }

        return [...$problems, ...$this->brokenLinks($decision)];
    }

    /**
     * @return list<string> what the index leaves out, or says differently
     */
    public function problemsOfTheIndex(): array
    {
        $index = is_file($this->directory . '/' . self::INDEX) ? (string) file_get_contents($this->directory . '/' . self::INDEX) : '';
        preg_match_all('/^\| \[\d{3}\]\(([^)]+)\) \| (.+?) \| (\w+)/m', $index, $rows, \PREG_SET_ORDER);
        $listed = array_map(static fn (array $row): string => \sprintf('%s | %s | %s', $row[1], $row[2], $row[3]), $rows);
        $expected = array_values(array_map(static fn (Decision $decision): string => \sprintf('%s | %s | %s', $decision->file, $decision->title(), $decision->state()), $this->all()));

        return array_values([
            ...array_map(static fn (string $row): string => 'The index misses: ' . $row, array_diff($expected, $listed)),
            ...array_map(static fn (string $row): string => 'The index has what is not there: ' . $row, array_diff($listed, $expected)),
            ...($listed !== $expected && array_diff($expected, $listed) === [] && array_diff($listed, $expected) === [] ? ['The index is not in the order of the numbers.'] : []),
        ]);
    }

    /**
     * @return list<string>
     */
    private function brokenLinks(Decision $decision): array
    {
        preg_match_all('/\]\((?!\w+:|#)([^)#\s]+)/', $decision->text, $links);

        return array_values(array_map(
            static fn (string $link): string => \sprintf('It links to %s, which is not there.', $link),
            array_filter(array_unique($links[1]), fn (string $link): bool => ! file_exists($this->directory . '/' . $link)),
        ));
    }
}
