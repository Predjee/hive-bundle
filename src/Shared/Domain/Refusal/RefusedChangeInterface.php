<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Refusal;

/**
 * A rule refuses what an editor asked for. The message is an `admin` translation key; the admin answers it with a 422 and shows it.
 *
 * @api
 */
interface RefusedChangeInterface extends \Throwable
{
    /**
     * The field the editor has to change, empty when no field is to blame.
     */
    public function property(): string;

    /**
     * @return array<string, string|int> placeholders of the message, such as `{code}`
     */
    public function parameters(): array;
}
