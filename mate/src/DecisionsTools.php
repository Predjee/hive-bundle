<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\AI\Mate\Attribute\MateTool;

/**
 * @internal
 */
final readonly class DecisionsTools
{
    public function __construct(
        private Decisions $decisions,
    ) {
    }

    /**
     * @param string $decision The number of one, such as "106"; empty for all of them and the index
     * @return array{checked: int, problems: list<array{decision: string, problem: string}>, hint: string}
     */
    #[MateTool('hive-decisions-check', 'Check architecture decisions', 'Check the architecture decisions (ADRs) in docs/adr of this project: a state with a date, every part filled in, classes, options, paths and tests that exist, links that work and an index that has them all. Changes nothing.')]
    public function check(string $decision = ''): array
    {
        $all = $this->decisions->all();
        if ($all === []) {
            return [
                'checked' => 0,
                'problems' => [],
                'hint' => 'This project has no decisions in docs/adr with a name such as 001-what-was-decided.md.',
            ];
        }
        $chosen = $decision === '' ? $all : [
            $decision => $all[$decision] ?? throw new \InvalidArgumentException(\sprintf('There is no decision "%s" in docs/adr. The last one is %s.', $decision, array_key_last($all))),
        ];

        $problems = [];
        foreach ($chosen as $number => $one) {
            foreach ($this->decisions->problemsOf($one) as $problem) {
                $problems[] = [
                    'decision' => (string) $number,
                    'problem' => $problem,
                ];
            }
        }
        foreach ($decision === '' ? $this->decisions->problemsOfTheIndex() : [] as $problem) {
            $problems[] = [
                'decision' => 'index',
                'problem' => $problem,
            ];
        }

        return [
            'checked' => \count($chosen),
            'problems' => $problems,
            'hint' => 'This checks names and form. Read beside the code whether each sentence of Decision says what the code does: no tool can.',
        ];
    }
}
