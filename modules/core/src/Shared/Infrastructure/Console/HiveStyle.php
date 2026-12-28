<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Terminal;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;

/**
 * How the commands of Hive look. Without colours, as in a log or for a program that reads along, there is no drawing, a word says how it
 * went, and no line is broken.
 *
 * @internal
 */
final class HiveStyle extends SymfonyStyle
{
    private const string AMBER = '#f5a524';

    private const string SLATE = '#7c8ba1';

    /**
     * Amber that can be read on a white terminal as well as on a black one.
     */
    private const string ACCENT = '#c77700';

    /**
     * The mark of Hive, two rows of it on a line: amber, slate or nothing.
     */
    private const array MARK = [
        '  AAAAAA  ', '  AAAAAA  ',
        'SS AAAA SS', 'SSS AA SSS',
        'SSSS  SSSS', 'SSSS  SSSS',
        ' SSS  SSS ', '  SS  SS  ',
    ];

    /**
     * What somebody types or copies: it stays on one line, and stands out.
     */
    private const string TYPED = '/(?:bin\/\w+ [\w-]+(?::[\w-]+)+(?: async)?|composer require \S+|\{\{ \w+\(\) }})/';

    private const string KEPT_SPACE = "\x1f";

    private const int WIDEST = 110;

    private const int LABEL = 28;

    public function __construct(
        public readonly InputInterface $asked,
        OutputInterface $output,
    ) {
        parent::__construct($asked, $output);
        // What Symfony asks its questions in.
        $output->getFormatter()->setStyle('info', new OutputFormatterStyle(null, null, ['bold']));
        $output->getFormatter()->setStyle('comment', new OutputFormatterStyle(self::ACCENT));
    }

    public function banner(string $about): void
    {
        if (! $this->isDecorated()) {
            $this->writeln(['', 'Yiggle Hive: ' . $about, '']);

            return;
        }
        $beside = ['', '<fg=gray>Yiggle</> <options=bold>Hive</>', \sprintf('<fg=gray>%s</>', $about), ''];
        $this->writeln('');
        foreach (array_chunk(self::MARK, 2) as $line => [$upper, $lower]) {
            $this->writeln('  ' . implode('', array_map(self::pixel(...), str_split($upper), str_split($lower))) . '   ' . $beside[$line]);
        }
        $this->writeln('');
    }

    #[\Override]
    public function section(string $message): void
    {
        $this->writeln(['', \sprintf(' %s <options=bold>%s</>', $this->isDecorated() ? \sprintf('<fg=%s>◆</>', self::AMBER) : '#', OutputFormatter::escape($message))]);
    }

    /**
     * What a section is about, below its title.
     */
    public function explain(string $text): void
    {
        $this->writeln([...array_map(static fn (string $line): string => \sprintf('   <fg=gray>%s</>', OutputFormatter::escape($line)), $this->lines($text, 3)), '']);
    }

    /**
     * What somebody chose, where the list was.
     */
    public function answer(string $chosen): void
    {
        $this->writeln(array_map(static fn (string $line): string => '   ' . OutputFormatter::escape($line), $this->lines($chosen, 3)));
    }

    /**
     * What takes a while, until `result` says how it went.
     */
    public function busy(string $label): void
    {
        $this->isDecorated() && $this->write(\sprintf(' <fg=%s>◌</> %s <fg=gray>…</>', self::AMBER, OutputFormatter::escape($label)));
    }

    public function result(CheckResult $result): void
    {
        $label = $result->label . str_repeat(' ', max(0, self::LABEL - mb_strlen($result->label)));
        $lines = $this->lines($result->message, self::LABEL + 4);
        if (! $this->isDecorated()) {
            $this->writeln(\sprintf(' %-4s %s %s', self::word($result->status), OutputFormatter::escape($label), OutputFormatter::escape($result->message)));

            return;
        }
        $this->write("\r\e[2K");
        foreach ($lines as $number => $line) {
            $this->writeln($number === 0 ? \sprintf(' %s %s %s', self::sign($result->status), OutputFormatter::escape($label), self::marked($line)) : str_repeat(' ', self::LABEL + 4) . self::marked($line));
        }
    }

    /**
     * What is left to do, in order.
     *
     * @param list<string> $steps
     */
    public function steps(array $steps): void
    {
        $this->writeln('');
        foreach ($steps as $number => $step) {
            foreach ($this->lines($step, 6) as $line => $text) {
                $this->writeln(($line === 0 ? \sprintf('  <comment>%2d</comment>  ', $number + 1) : '      ') . self::marked($text));
            }
        }
        $this->writeln('');
    }

    /**
     * @return list<string> that fit beside what stands before them
     */
    private function lines(string $text, int $before): array
    {
        if (! $this->isDecorated()) {
            return [$text];
        }
        $kept = (string) preg_replace_callback(self::TYPED, static fn (array $typed): string => str_replace(' ', self::KEPT_SPACE, $typed[0]), $text);

        return explode("\n", str_replace(self::KEPT_SPACE, ' ', wordwrap($kept, max(30, min(self::WIDEST, new Terminal()->getWidth()) - $before - 1))));
    }

    private static function marked(string $line): string
    {
        return (string) preg_replace(self::TYPED, '<comment>$0</comment>', OutputFormatter::escape($line));
    }

    private static function pixel(string $upper, string $lower): string
    {
        $colors = [
            'A' => self::AMBER,
            'S' => self::SLATE,
        ];

        return match (true) {
            $upper === ' ' && $lower === ' ' => ' ',
            $upper === ' ' => \sprintf('<fg=%s>▄</>', $colors[$lower]),
            $lower === ' ' => \sprintf('<fg=%s>▀</>', $colors[$upper]),
            $upper === $lower => \sprintf('<fg=%s>█</>', $colors[$upper]),
            default => \sprintf('<fg=%s;bg=%s>▀</>', $colors[$upper], $colors[$lower]),
        };
    }

    private static function sign(CheckStatus $status): string
    {
        return match ($status) {
            CheckStatus::Ok => '<fg=green>✔</>',
            CheckStatus::Skipped => '<fg=gray>–</>',
            CheckStatus::Warning => \sprintf('<fg=%s;options=bold>!</>', self::AMBER),
            CheckStatus::Error => '<fg=red;options=bold>✖</>',
        };
    }

    private static function word(CheckStatus $status): string
    {
        return match ($status) {
            CheckStatus::Ok => 'OK',
            CheckStatus::Skipped => 'SKIP',
            CheckStatus::Warning => 'WARN',
            CheckStatus::Error => 'FAIL',
        };
    }
}
