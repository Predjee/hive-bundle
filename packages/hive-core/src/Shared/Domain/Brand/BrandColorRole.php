<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * A colour of the brand, by what it is used for. The value is the configuration key and the mail token.
 *
 * @api
 */
enum BrandColorRole: string
{
    case Primary = 'primary';
    case OnPrimary = 'on_primary';
    case PrimaryText = 'primary_text';
    case Text = 'text';
    case Muted = 'muted';
    case Border = 'border';
    case Surface = 'surface';
    case Background = 'background';
    case Danger = 'danger';

    /**
     * The custom property the form's stylesheet reads.
     */
    public function cssProperty(): string
    {
        return match ($this) {
            self::Surface => '--hive-card',
            self::Background => '--hive-bg',
            default => '--hive-' . str_replace('_', '-', $this->value),
        };
    }
}
