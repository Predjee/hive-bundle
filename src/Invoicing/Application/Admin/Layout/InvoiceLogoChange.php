<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

/**
 * What the editor does with the logo: keep the saved one, remove it, or copy a media item's file.
 *
 * @internal
 */
final readonly class InvoiceLogoChange
{
    public const string KEEP = 'keep';

    private function __construct(
        private bool $keep,
        private ?int $mediaId,
    ) {
    }

    public static function keep(): self
    {
        return new self(true, null);
    }

    public static function remove(): self
    {
        return new self(false, null);
    }

    public static function fromMedia(int $mediaId): self
    {
        return new self(false, $mediaId);
    }

    /**
     * `"keep"` or no value keeps the logo, `null` removes it, a positive number is the media item to copy.
     *
     * @throws InvalidInvoiceLayout
     */
    public static function fromRequest(mixed $value, bool $given): self
    {
        return match (true) {
            ! $given, $value === self::KEEP => self::keep(),
            $value === null => self::remove(),
            \is_int($value) && $value > 0 => self::fromMedia($value),
            default => throw InvalidInvoiceLayout::at('style.logo', InvoiceLayoutViolation::LOGO),
        };
    }

    /**
     * @throws InvalidInvoiceLayout
     */
    public function applyTo(?InvoiceLogo $current, InvoiceLogoSourceInterface $source): ?InvoiceLogo
    {
        if ($this->keep) {
            return $current;
        }

        return $this->mediaId === null ? null : $source->fromMedia($this->mediaId);
    }
}
