<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Template;

/**
 * The code of one Twig template: the blocks an override can change, and a short mark per part to see later whether it
 * changed.
 *
 * @internal
 */
final readonly class TemplateSource
{
    /**
     * The part that stands for the template as a whole.
     */
    public const string WHOLE = '*';

    /**
     * @param array<string, string> $blocks code between the tags by name, nested blocks included
     */
    private function __construct(
        public string $code,
        public array $blocks,
    ) {
    }

    public static function of(string $code): self
    {
        // Comments may quote a tag, so they are blanked out without moving anything.
        $visible = (string) preg_replace_callback('/\{#.*?#\}/s', static fn (array $comment): string => str_repeat(' ', \strlen($comment[0])), $code);
        preg_match_all('/\{%[-~]?\s*(block|endblock)\b\s*([\w]*)\s*(.*?)\s*[-~]?%\}/s', $visible, $tags, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE);

        $blocks = [];
        $open = [];
        foreach ($tags as $tag) {
            [$text, $start] = $tag[0];
            if ($tag[1][0] === 'endblock') {
                [$name, $from] = array_pop($open) ?? ['', 0];
                $blocks[$name] = substr($code, $from, $start - $from);
            } elseif ($tag[3][0] !== '') {
                $blocks[$tag[2][0]] = '{{ ' . $tag[3][0] . ' }}';
            } else {
                $blocks[$tag[2][0]] = '';
                $open[] = [$tag[2][0], $start + \strlen($text)];
            }
        }

        return new self($code, $blocks);
    }

    public function extendsAnother(): bool
    {
        return preg_match('/\{%[-~]?\s*extends\b/', $this->code) === 1;
    }

    /**
     * Null when it names its translations' domain itself.
     */
    public function translationDomain(): ?string
    {
        return preg_match('/\{%[-~]?\s*trans_default_domain\s+[\'"]([\w.]+)[\'"]/', $this->code, $domain) === 1 ? $domain[1] : null;
    }

    /**
     * Indentation and line breaks do not count. Null for a part it does not have.
     */
    public function mark(string $part): ?string
    {
        $code = $part === self::WHOLE ? $this->code : $this->blocks[$part] ?? null;

        return $code === null ? null : substr(hash('sha256', trim((string) preg_replace('/\s+/', ' ', $code))), 0, 10);
    }
}
