<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Places;

/**
 * A barcode every scanner reads, for the codes on the shelves. Set B holds letters, digits and signs, and no accents.
 *
 * @internal
 */
final readonly class Code128
{
    /**
     * Widths of three bars and three gaps in turn, six digits per value of the standard.
     */
    private const string WIDTHS = '212222222122222221121223121322131222122213122312132212221213221312231212112232122132122231113222123122123221223211221132221231213212223112312131311222321122321221312212322112322211212123212321232121111323131123131321112313132113132311211313231113231311112133112331132131113123113321133121313121211331231131213113213311213131311123311321331121312113312311332111314111221411431111111224111422121124121421141122141221112214112412122114122411142112142211241211221114413111241112134111111242121142121241114212124112124211411212421112421211212141214121412121111143111341131141114113114311411113411311113141114131311141411131211412211214211232';

    private const int EACH = 6;

    private const int START_B = 104;

    private const string STOP = '2331112';

    private function __construct()
    {
    }

    /**
     * @return list<array{int, int}> where each bar starts and how wide it is, in units; none for a code it cannot write
     */
    public static function bars(string $text): array
    {
        if (preg_match('/^[\x20-\x7E]+$/', $text) !== 1) {
            return [];
        }
        $values = array_map(static fn (string $character): int => \ord($character) - 32, str_split($text));
        $check = self::START_B;
        foreach ($values as $position => $value) {
            $check += ($position + 1) * $value;
        }
        $widths = implode('', array_map(static fn (int $value): string => substr(self::WIDTHS, $value * self::EACH, self::EACH), [self::START_B, ...$values, $check % 103])) . self::STOP;
        $bars = [];
        $at = 0;
        foreach (str_split($widths) as $index => $width) {
            if ($index % 2 === 0) {
                $bars[] = [$at, (int) $width];
            }
            $at += (int) $width;
        }

        return $bars;
    }
}
