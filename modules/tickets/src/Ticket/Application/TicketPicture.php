<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

/**
 * The code of a ticket as a picture: a PNG for a mail, as mail programs show no other, and an SVG for a page.
 *
 * @internal
 */
final readonly class TicketPicture
{
    /**
     * Scanners find the code by the white around it, in squares.
     */
    private const int MARGIN = 4;

    private const int PIXELS_PER_SQUARE = 12;

    public function __construct(
        private QrCodeInterface $codes,
    ) {
    }

    public function svg(string $code): string
    {
        $path = '';
        $rows = $this->codes->squares($code);
        foreach ($rows as $y => $row) {
            foreach (array_keys($row, true, true) as $x) {
                $path .= \sprintf('M%d %dh1v1h-1z', $x + self::MARGIN, $y + self::MARGIN);
            }
        }

        return \sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" shape-rendering="crispEdges" aria-hidden="true"><path fill="#fff" d="M0 0h%1$dv%1$dH0z"/><path fill="#000" d="%2$s"/></svg>', \count($rows) + 2 * self::MARGIN, $path);
    }

    /**
     * Black and white, one bit per pixel.
     */
    public function png(string $code): string
    {
        $rows = $this->codes->squares($code);
        $size = (\count($rows) + 2 * self::MARGIN) * self::PIXELS_PER_SQUARE;
        $white = str_repeat('1', self::MARGIN * self::PIXELS_PER_SQUARE);
        $margin = str_repeat(self::line(str_repeat('1', $size)), self::MARGIN * self::PIXELS_PER_SQUARE);
        $lines = array_map(static fn (array $row): string => str_repeat(self::line($white . implode('', array_map(static fn (bool $dark): string => str_repeat($dark ? '0' : '1', self::PIXELS_PER_SQUARE), $row)) . $white), self::PIXELS_PER_SQUARE), $rows);

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNCCCCC', $size, $size, 1, 0, 0, 0, 0))
            . self::chunk('IDAT', (string) gzcompress($margin . implode('', $lines) . $margin, 9))
            . self::chunk('IEND', '');
    }

    /**
     * @param string $bits of one row of pixels
     */
    private static function line(string $bits): string
    {
        return "\0" . implode('', array_map(static fn (string $byte): string => \chr((int) bindec(str_pad($byte, 8, '1')) & 0xFF), str_split($bits, 8)));
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', \strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
