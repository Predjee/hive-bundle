<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Cursor;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Terminal;

/**
 * Shows a list to tick with the arrows and the space bar, or as numbers to type in a terminal that cannot.
 *
 * @internal
 */
final readonly class TickList
{
    private const string STOP = "\x03";

    /**
     * A terminal that types numbers cannot leave everything out in another way.
     */
    private const string NONE = 'None of these';

    /**
     * @return list<string> the keys of what is ticked
     *
     * @throws \RuntimeException when somebody stops with Ctrl+C
     */
    public function ask(string $question, Ticks $ticks, InputInterface $input, OutputInterface $output): array
    {
        $stream = $input instanceof StreamableInputInterface ? $input->getStream() ?? \STDIN : \STDIN;
        if (! stream_isatty($stream) || ! Terminal::hasSttyAvailable()) {
            return $this->askByNumber($question, $ticks, new SymfonyStyle($input, $output));
        }
        $output->writeln([$question, '<fg=gray>Arrows to move, space to tick, enter to go on.</>', '']);
        $before = trim((string) shell_exec('stty -g'));
        shell_exec('stty -icanon -echo -isig');
        $cursor = new Cursor($output);
        $cursor->hide();
        try {
            $this->show($ticks, $output);
            while (self::press((string) fread($stream, 3), $ticks)) {
                $cursor->moveUp(\count($ticks->labels));
                $this->show($ticks, $output);
            }
        } finally {
            shell_exec('stty ' . escapeshellarg($before));
            $cursor->show();
        }

        return $ticks->keys();
    }

    /**
     * @return bool false when the list is done
     */
    private static function press(string $key, Ticks $ticks): bool
    {
        match ($key) {
            "\e[A", 'k' => $ticks->move(-1),
            "\e[B", 'j', "\t" => $ticks->move(1),
            ' ' => $ticks->toggle(),
            self::STOP, 'q' => throw new \RuntimeException('Stopped; nothing was changed.'),
            default => null,
        };

        return ! \in_array($key, ["\n", "\r", ''], true);
    }

    private function show(Ticks $ticks, OutputInterface $output): void
    {
        foreach (array_keys($ticks->labels) as $key) {
            $output->writeln("\r\e[2K" . self::line($key, $ticks));
        }
    }

    private static function line(string $key, Ticks $ticks): string
    {
        [$arrow, $style] = $ticks->isAt($key) ? ['<fg=green>›</>', 'options=bold'] : [' ', 'fg=default'];

        return \sprintf(' %s %s  <%s>%s</>%s', $arrow, $ticks->has($key) ? '<fg=green>●</>' : '<fg=gray>○</>', $style, $ticks->labels[$key], $ticks->isFixed($key) ? '  <fg=gray>installed</>' : '');
    }

    /**
     * @return list<string>
     */
    private function askByNumber(string $question, Ticks $ticks, SymfonyStyle $io): array
    {
        $keys = array_keys($ticks->labels);
        $numbers = array_map(static fn (string $key): int => (int) array_search($key, $keys, true) + 1, $ticks->keys());
        $choices = array_combine(range(1, \count($keys)), array_values($ticks->labels));
        $asked = new ChoiceQuestion($question . ' (such as 1,2)', $numbers === [] ? [self::NONE, ...$choices] : $choices, implode(',', $numbers ?: [0]));
        $asked->setMultiselect(true);
        $answer = $io->askQuestion($asked);
        $chosen = array_values(array_intersect_key(array_flip($ticks->labels), array_flip(\is_array($answer) ? $answer : [])));

        return array_values(array_unique([...array_filter($keys, $ticks->isFixed(...)), ...$chosen]));
    }
}
