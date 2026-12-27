<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

/**
 * A written explanation, for what no fact can say. Its keys are in the admin translations.
 *
 * @internal
 */
enum HelpTopic: string
{
    case Style = 'style';

    private const string PREFIX = 'yiggle_hive.help.topics.';

    public function titleKey(): string
    {
        return self::PREFIX . $this->value . '.title';
    }

    /**
     * @return list<string> in the order they are read
     */
    public function stepKeys(): array
    {
        return match ($this) {
            self::Style => array_map(fn (string $step): string => self::PREFIX . $this->value . '.steps.' . $step, ['configuration', 'house_style', 'form', 'mail_invoice']),
        };
    }
}
