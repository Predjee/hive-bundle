<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceTypeface;
use Yiggle\Hive\Shared\Application\File\PublicFilesInterface;

/**
 * The font files of a layout version, inline as data URIs: dompdf embeds them without reading a file outside its
 * chroot, and the browser preview shows the same. A file that is gone leaves the font's generic family.
 *
 * @internal
 */
final readonly class InvoiceFontFaces
{
    private const int MAX_BYTES = 5_000_000;

    public function __construct(
        private PublicFilesInterface $files,
    ) {
    }

    /**
     * @return list<array{family: string, weight: int, src: string}>
     */
    public function of(InvoiceBrand $brand): array
    {
        $faces = [];
        foreach ([$brand->body, $brand->heading] as $typeface) {
            foreach ($this->facesOf($typeface) as $face) {
                $faces[$face['family'] . '/' . $face['weight']] = $face;
            }
        }

        return array_values($faces);
    }

    /**
     * @return list<array{family: string, weight: int, src: string}>
     */
    private function facesOf(InvoiceTypeface $typeface): array
    {
        $faces = [];
        foreach (array_filter([
            400 => $typeface->regularFile,
            700 => $typeface->boldFile,
        ]) as $weight => $file) {
            $bytes = $this->files->read($file, self::MAX_BYTES);
            if ($bytes !== null) {
                $faces[] = [
                    'family' => $typeface->family,
                    'weight' => $weight,
                    'src' => 'data:font/ttf;base64,' . base64_encode($bytes),
                ];
            }
        }

        return $faces;
    }
}
