<?php

declare(strict_types=1);

namespace Yiggle\HiveAssaAbloy;

use Yiggle\Hive\Shared\Application\Access\GateStaysClosed;

/**
 * As much of Modbus TCP as a gate needs: switch a coil on, and off again.
 *
 * @internal
 */
final readonly class Modbus
{
    private const int SECONDS = 2;

    private const int WRITE_COIL = 0x05;

    private const int ON = 0xFF00;

    private const int OFF = 0x0000;

    /**
     * Header and function code. A refusal is one byte longer, an answer to what we ask five.
     */
    private const int ANSWER_LENGTH = 12;

    private const int REFUSAL_LENGTH = 9;

    /**
     * @throws GateStaysClosed
     */
    public function pulse(string $host, int $port, int $unit, int $coil, int $milliseconds): void
    {
        $line = $this->connect($host, $port);
        try {
            $this->write($line, $unit, $coil, self::ON);
            if ($milliseconds > 0) {
                usleep($milliseconds * 1000);
                $this->write($line, $unit, $coil, self::OFF);
            }
        } finally {
            fclose($line);
        }
    }

    /**
     * @return resource
     *
     * @throws GateStaysClosed
     */
    public function connect(string $host, int $port): mixed
    {
        $line = @stream_socket_client(\sprintf('tcp://%s:%d', $host, $port), $code, $problem, self::SECONDS);
        if ($line === false) {
            throw new GateStaysClosed(\sprintf('%s:%d does not answer: %s', $host, $port, $problem));
        }
        stream_set_timeout($line, self::SECONDS);

        return $line;
    }

    /**
     * @param resource $line
     */
    private function write(mixed $line, int $unit, int $coil, int $value): void
    {
        $question = pack('nnnCCnn', random_int(0, 0xFFFF), 0, 6, $unit, self::WRITE_COIL, $coil, $value);
        fwrite($line, $question);
        $answer = $this->read($line, self::REFUSAL_LENGTH);
        if ((\ord($answer[7]) & 0x80) !== 0) {
            throw new GateStaysClosed(\sprintf('It refuses coil %d of unit %d with Modbus code %d.', $coil, $unit, \ord($answer[8])));
        }
        // It repeats the question when it did as asked.
        if ($answer . $this->read($line, self::ANSWER_LENGTH - self::REFUSAL_LENGTH) !== $question) {
            throw new GateStaysClosed('It gives another answer than Modbus knows.');
        }
    }

    /**
     * @param resource        $line
     * @param positive-int $length
     */
    private function read(mixed $line, int $length): string
    {
        $answer = (string) stream_get_contents($line, $length);

        return \strlen($answer) === $length ? $answer : throw new GateStaysClosed('It took the question and gave no answer.');
    }
}
