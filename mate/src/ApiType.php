<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

/**
 * A type a project may build on: it says `@api`.
 *
 * @internal
 */
final readonly class ApiType
{
    private const string DECLARATION = '/^(?:#\[.*\]\R)*(?:abstract |final |readonly )*(?<kind>interface|class|enum|trait) (?<name>\w+)/m';

    private function __construct(
        public string $name,
        public string $class,
        public string $kind,
        public string $says,
        public string $code,
    ) {
    }

    /**
     * Null for a type that is not for others.
     */
    public static function of(string $code): ?self
    {
        if (preg_match(self::DECLARATION, $code, $type, \PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $before = substr($code, 0, $type[0][1]);
        $comment = substr($before, (int) strrpos($before, '/**'));
        if (preg_match('/@api\b/', $comment) !== 1 || preg_match('/^namespace ([\w\\\\]+);/m', $code, $namespace) !== 1) {
            return null;
        }

        return new self($type['name'][0], $namespace[1] . '\\' . $type['name'][0], $type['kind'][0], self::said($comment), $code);
    }

    /**
     * @param list<string> $words Lower case.
     */
    public function answers(array $words): bool
    {
        $said = mb_strtolower($this->class . ' ' . $this->says);

        return array_all($words, static fn (string $word): bool => str_contains($said, $word));
    }

    /**
     * @return array{name: string, class: string, kind: string, says: string}
     */
    public function summary(): array
    {
        return [
            'name' => $this->name,
            'class' => $this->class,
            'kind' => $this->kind,
            'says' => $this->says,
        ];
    }

    private static function said(string $comment): string
    {
        $lines = preg_replace('~^\s*/?\*+/?[ \t]?~m', '', $comment) ?? '';

        return trim(preg_replace('/\s+/', ' ', explode('@', $lines, 2)[0]) ?? '');
    }
}
