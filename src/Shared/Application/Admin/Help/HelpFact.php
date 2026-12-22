<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

/**
 * One sentence about how a screen relates to others: a translation key of the admin domain with its values, and
 * where it leads.
 *
 * @internal
 */
final readonly class HelpFact
{
    /**
     * @param array<string, string|int> $parameters
     */
    private function __construct(
        public string $key,
        public array $parameters,
        public ?string $swatch,
        public ?HelpLink $link,
    ) {
    }

    /**
     * @param array<string, string|int> $parameters
     */
    public static function of(string $key, array $parameters = []): self
    {
        return new self($key, $parameters, null, null);
    }

    public function withSwatch(string $hex): self
    {
        return new self($this->key, $this->parameters, $hex, $this->link);
    }

    public function withLink(HelpLink $link): self
    {
        return new self($this->key, $this->parameters, $this->swatch, $link);
    }
}
