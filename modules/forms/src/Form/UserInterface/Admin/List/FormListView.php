<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\List;

/**
 * The views of the forms list, each a count of what it holds; the request names one as `?chip=`.
 *
 * @internal
 */
enum FormListView: string
{
    case All = 'all';
    case Online = 'online';
    case Draft = 'draft';

    public static function fromQuery(string $chip): self
    {
        return self::tryFrom($chip) ?? self::All;
    }

    public function label(): string
    {
        return 'yiggle_hive.form.list_view.' . $this->value;
    }

    /**
     * Whether its forms are published, or null for both.
     */
    public function published(): ?bool
    {
        return match ($this) {
            self::All => null,
            self::Online => true,
            self::Draft => false,
        };
    }
}
