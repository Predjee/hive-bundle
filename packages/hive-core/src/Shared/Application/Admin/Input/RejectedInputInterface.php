<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Input;

/**
 * Throw it while handling admin input to refuse it for a rule the request DTO cannot check, such as one that needs
 * what is stored. The admin answers it with the same 422 as a failed constraint, each error next to its field.
 *
 * @api
 */
interface RejectedInputInterface extends \Throwable
{
    /**
     * @return non-empty-list<InputError>
     */
    public function errors(): array;
}
