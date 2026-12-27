<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * @api
 */
final readonly class BrandTypography
{
    public function __construct(
        public BrandFont $body,
        public BrandFont $heading,
    ) {
    }

    public function with(?BrandFont $body, ?BrandFont $heading): self
    {
        return new self($body ?? $this->body, $heading ?? $this->heading);
    }
}
