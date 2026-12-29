<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Bacon;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Yiggle\Hive\Ticket\Application\QrCodeInterface;

/**
 * @internal
 */
final readonly class BaconQrCode implements QrCodeInterface
{
    #[\Override]
    public function squares(string $text): array
    {
        $rows = [];
        // Quarter: still readable with a thumb or a crease over it.
        foreach (Encoder::encode($text, ErrorCorrectionLevel::Q())->getMatrix()->getArray() as $row) {
            $rows[] = array_map(static fn (?int $square): bool => $square === 1, array_values($row?->toArray() ?? []));
        }

        return $rows ?: throw new \LogicException('A QR code has squares.');
    }
}
