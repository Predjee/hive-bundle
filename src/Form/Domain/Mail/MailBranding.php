<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Mail;

/**
 * Null means "use the bundle configuration".
 *
 * @internal
 */
final readonly class MailBranding
{
    public const string COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/D';

    public function __construct(
        public ?string $footerText = null,
        public ?string $template = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $text = static fn (mixed $value): ?string => \is_string($value) && trim($value) !== '' ? $value : null;

        return new self(
            $text($data['footerText'] ?? null),
            $text($data['template'] ?? null),
        );
    }

    /**
     * @return array{footerText: string|null, template: string|null}
     */
    public function toArray(): array
    {
        return [
            'footerText' => $this->footerText,
            'template' => $this->template,
        ];
    }
}
