<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Template;

/**
 * A template of the site that replaces one of the bundle, with the marks of the originals it was made from. An override
 * made by hand has no marks, so nothing is known about what it started from.
 *
 * @internal
 */
final readonly class TemplateOverride
{
    private const string NOTE = '/\{#-? yiggle:hive:template ([^#]*?) ?-?#\}\n?/';

    /**
     * @param array<string, string> $marks by part
     */
    private function __construct(
        public string $name,
        public TemplateSource $source,
        public array $marks,
    ) {
    }

    public static function of(string $name, string $code): self
    {
        $marks = [];
        if (preg_match(self::NOTE, $code, $note) === 1) {
            foreach (explode(' ', $note[1]) as $mark) {
                [$part, $value] = [...explode('=', $mark, 2), ''];
                $marks[$part] = $value;
            }
        }

        return new self($name, TemplateSource::of($code), $marks);
    }

    /**
     * Starts one that changes only blocks, or that replaces everything.
     */
    public static function start(string $name, TemplateSource $original, bool $whole): self
    {
        if ($whole) {
            return self::of($name, $original->code)->marked($original, [TemplateSource::WHOLE]);
        }
        $domain = $original->translationDomain();

        return self::of($name, \sprintf("{%% extends '@!YiggleHive/%s' %%}\n", $name) . ($domain === null ? '' : \sprintf("{%% trans_default_domain '%s' %%}\n", $domain)));
    }

    public function withBlock(string $block, TemplateSource $original): self
    {
        $code = $original->blocks[$block];
        // A macro of the original is not one of the override.
        if (str_contains($code, '_self.')) {
            $code = \sprintf("{%% import '@!YiggleHive/%s' as original %%}", $this->name) . str_replace('_self.', 'original.', $code);
        }

        return self::of($this->name, rtrim($this->source->code) . \sprintf("\n\n{%% block %s %%}%s{%% endblock %%}\n", $block, $code))
            ->marked($original, [...array_map(strval(...), array_keys($this->marks)), $block], $this->marks);
    }

    /**
     * The same override, compared from now on with the originals as they are.
     */
    public function accepted(TemplateSource $original): self
    {
        $parts = $this->replacesAll() ? [TemplateSource::WHOLE] : array_map(strval(...), array_keys($this->source->blocks));

        return $this->marked($original, $parts);
    }

    public function replacesAll(): bool
    {
        return preg_match('/\{%[-~]?\s*extends\s+[\'"]@!YiggleHive\//', $this->source->code) !== 1;
    }

    /**
     * @return list<string> the parts whose original is another one now
     */
    public function outdatedParts(TemplateSource $original): array
    {
        return array_values(array_filter(array_map(strval(...), array_keys($this->marks)), fn (string $part): bool => $original->mark($part) !== $this->marks[$part]));
    }

    /**
     * @return list<string> blocks that change nothing, as the original does not have them
     */
    public function unknownBlocks(TemplateSource $original): array
    {
        // A page also has the blocks of the site's own page template.
        return $this->replacesAll() || $original->extendsAnother() ? [] : array_map(strval(...), array_keys(array_diff_key($this->source->blocks, $original->blocks)));
    }

    /**
     * @param list<string>          $parts
     * @param array<string, string> $known marks to keep
     */
    private function marked(TemplateSource $original, array $parts, array $known = []): self
    {
        $marks = [];
        foreach ($parts as $part) {
            $mark = $known[$part] ?? $original->mark($part);
            if ($mark !== null) {
                $marks[$part] = $mark;
            }
        }
        $code = (string) preg_replace(self::NOTE, '', $this->source->code);
        $note = implode(' ', array_map(static fn (string $part, string $mark): string => $part . '=' . $mark, array_map(strval(...), array_keys($marks)), $marks));

        return self::of($this->name, $note === '' ? $code : '{#- yiggle:hive:template ' . $note . " -#}\n" . $code);
    }
}
