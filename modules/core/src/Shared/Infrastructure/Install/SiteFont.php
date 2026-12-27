<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

/**
 * A font the site hosts, by the names of its files.
 *
 * @internal
 */
final readonly class SiteFont
{
    /**
     * @param string $regular a public path, such as `/fonts/inter-regular.woff2`
     */
    public function __construct(
        public string $name,
        public string $family,
        private string $regular,
        private ?string $bold,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function configuration(): array
    {
        return [
            'family' => $this->family,
            'regular' => $this->regular,
        ] + ($this->bold === null ? [] : [
            'bold' => $this->bold,
        ]);
    }
}
