<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ticket;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Infrastructure\Bacon\BaconQrCode;

/**
 * The picture is the code, square by square, with white around it.
 */
final class TicketPictureTest extends TestCase
{
    private const string CODE = 'K7M4-Q2XP-9HTR-3WBA';

    public function testThePictureInAMailHasEverySquareOfTheCode(): void
    {
        $squares = new BaconQrCode()->squares(self::CODE);
        $side = \count($squares) + 8;
        [$width, $lines] = self::pixels(new TicketPicture(new BaconQrCode())->png(self::CODE));
        $perSquare = intdiv($width, $side);
        self::assertSame($side * $perSquare, $width);
        self::assertCount($width, $lines);

        $seen = [];
        for ($y = 0; $y < $side; ++$y) {
            for ($x = 0; $x < $side; ++$x) {
                $seen[$y][$x] = $lines[$y * $perSquare + 5][$x * $perSquare + 5] === '0';
            }
        }
        $empty = array_fill(0, $side, false);
        $expected = [$empty, $empty, $empty, $empty, ...array_map(static fn (array $row): array => [false, false, false, false, ...$row, false, false, false, false], $squares), $empty, $empty, $empty, $empty];
        self::assertSame($expected, $seen);
    }

    public function testThePictureOnAPageIsOneDrawing(): void
    {
        $svg = new TicketPicture(new BaconQrCode())->svg(self::CODE);

        self::assertStringStartsWith('<svg ', $svg);
        self::assertSame(array_sum(array_map(static fn (array $row): int => \count(array_filter($row)), new BaconQrCode()->squares(self::CODE))), substr_count($svg, 'h1v1h-1z'));
    }

    /**
     * Read as a mail program does: the signature, then chunks that each prove themselves.
     *
     * @return array{int, list<string>} the width, and a row of ones and zeroes per line
     */
    private static function pixels(string $png): array
    {
        self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
        $chunks = [];
        for ($at = 8; $at < \strlen($png); $at += 12 + $length) {
            /** @var array{length: int} $head */
            $head = unpack('Nlength', $png, $at);
            $length = $head['length'];
            $chunk = substr($png, $at + 4, 4 + $length);
            self::assertSame(pack('N', crc32($chunk)), substr($png, $at + 8 + $length, 4));
            $chunks[substr($chunk, 0, 4)] = substr($chunk, 4);
        }
        self::assertSame(['IHDR', 'IDAT', 'IEND'], array_keys($chunks));
        /** @var array{width: int, height: int} $size */
        $size = unpack('Nwidth/Nheight', $chunks['IHDR']);
        self::assertSame($size['width'], $size['height']);
        $bytes = max(1, 1 + intdiv($size['width'] + 7, 8));

        return [$size['width'], array_map(static fn (string $line): string => implode('', array_map(static fn (string $byte): string => str_pad(decbin(\ord($byte)), 8, '0', \STR_PAD_LEFT), str_split(substr($line, 1)))), str_split((string) gzuncompress($chunks['IDAT']), $bytes))];
    }
}
