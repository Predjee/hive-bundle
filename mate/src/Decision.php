<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

/**
 * One architecture decision, as a page with a state and a fixed set of parts.
 *
 * @internal
 */
final readonly class Decision
{
    private const string STATE = '/^## Status\n\n(Accepted|Proposed|Superseded|Deprecated)\b[^\n]*\(\d{4}-\d{2}-\d{2}\)/m';

    private const array PARTS = ['Context', 'Decision', 'Consequences', 'Alternatives considered', 'Affected contexts', 'Enforcement'];

    /**
     * They tell what was, or what was not chosen, so they may name what is gone.
     */
    private const array ABOUT_THE_PAST = ['Status', 'Context', 'Alternatives considered'];

    public function __construct(
        public string $file,
        public string $text,
    ) {
    }

    public function number(): string
    {
        return substr($this->file, 0, 3);
    }

    public function title(): string
    {
        return preg_match('/^# ADR \d{3}: (.+)$/m', $this->text, $found) === 1 ? $found[1] : '';
    }

    public function state(): string
    {
        return preg_match(self::STATE, $this->text, $found) === 1 ? $found[1] : '';
    }

    public function holds(): bool
    {
        return ! \in_array($this->state(), ['Superseded', 'Deprecated'], true);
    }

    /**
     * @return array<string, string> the text of each part by its heading
     */
    public function parts(): array
    {
        $pieces = preg_split('/^## (.+)$/m', $this->text, flags: \PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $parts = [];
        for ($i = 1; $i < \count($pieces); $i += 2) {
            $parts[trim($pieces[$i])] = trim($pieces[$i + 1] ?? '');
        }

        return $parts;
    }

    /**
     * @return list<string> what is missing or wrong in its form
     */
    public function problemsOfForm(): array
    {
        $parts = $this->parts();
        $problems = [];
        if (! str_starts_with($this->text, '# ADR ' . $this->number() . ': ')) {
            $problems[] = \sprintf('It has to start with "# ADR %s: " and a title.', $this->number());
        }
        if ($this->state() === '') {
            $problems[] = 'Status has to start with Accepted, Proposed, Superseded or Deprecated, and a date such as (2026-12-30).';
        }
        if ($this->state() === 'Superseded' && preg_match('/Superseded by \[ADR \d{3}\]\(/', $parts['Status'] ?? '') !== 1) {
            $problems[] = 'Status has to link to the ADR that supersedes it.';
        }
        foreach (self::PARTS as $part) {
            if (($parts[$part] ?? '') === '') {
                $problems[] = \sprintf('"## %s" is missing or empty.', $part);
            }
        }

        return $problems;
    }

    /**
     * @return list<string> what it names in code marks as something that is there
     */
    public function names(): array
    {
        $names = [];
        foreach (array_diff_key($this->parts(), array_flip(self::ABOUT_THE_PAST)) as $text) {
            preg_match_all('/`([^`\n]+)`/', (string) preg_replace('/^ *```.*?^ *```/ms', '', $text), $found);
            $names = [...$names, ...$found[1]];
        }

        return array_values(array_unique($names));
    }

    /**
     * Whether it says what fails when somebody does it differently: a test, a rule, a job, or a review.
     */
    public function saysWhatGuardsIt(): bool
    {
        return preg_match('/\w+Test\b|\.test\.mjs|deptrac|phpstan|PHPStan|\bCI\b|\breview/', $this->parts()['Enforcement'] ?? '') === 1;
    }
}
