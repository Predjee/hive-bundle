<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

/**
 * @internal
 */
final readonly class DocsSection
{
    private const int IN_THE_HEADING = 5;

    private const int AS_ONE_PHRASE = 10;

    private const int EXCERPT = 300;

    private function __construct(
        public string $page,
        public string $heading,
        public string $text,
    ) {
    }

    /**
     * @return list<self>
     */
    public static function allOf(string $page, string $markdown): array
    {
        $sections = [];
        $heading = '';
        $lines = [];
        $inCode = false;
        foreach (explode("\n", $markdown) as $line) {
            $inCode = str_starts_with(ltrim($line), '```') ? ! $inCode : $inCode;
            // A comment in a shell example starts with "#" too.
            if ($inCode || preg_match('/^#{1,6} (.+)$/', $line, $found) !== 1) {
                $lines[] = $line;

                continue;
            }

            $sections[] = new self($page, $heading, trim(implode("\n", $lines)));
            $heading = trim($found[1]);
            $lines = [];
        }

        $sections[] = new self($page, $heading, trim(implode("\n", $lines)));

        return array_values(array_filter($sections, static fn (self $section): bool => $section->text !== ''));
    }

    /**
     * How well it answers: a word in a heading says more than one in the text, and all the words more than one often.
     *
     * @param list<string> $words Lower case.
     */
    public function score(array $words): int
    {
        // A space in front, so that a word is found where one starts: "form" in "forms", not in "platform".
        $heading = ' ' . self::words($this->heading);
        $text = ' ' . self::words($this->text);

        $score = \count($words) > 1 && str_contains($heading . $text, ' ' . implode(' ', $words)) ? self::AS_ONE_PHRASE : 0;
        $found = 0;
        foreach ($words as $word) {
            $points = substr_count($heading, ' ' . $word) * self::IN_THE_HEADING + min(3, substr_count($text, ' ' . $word));
            $found += $points > 0 ? 1 : 0;
            $score += $points;
        }

        return $score * $found;
    }

    /**
     * Lower case, with one space between the words and no punctuation.
     */
    public static function words(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}_]+/u', ' ', mb_strtolower($text)) ?? '');
    }

    /**
     * @return array{page: string, heading: string, excerpt: string}
     */
    public function summary(): array
    {
        return [
            'page' => $this->page,
            'heading' => $this->heading,
            'excerpt' => mb_strimwidth($this->text, 0, self::EXCERPT, '…'),
        ];
    }
}
