<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

/**
 * The other system answered and does not want the order as it is, so trying again by itself is no use. Editors read the
 * reason and can try again.
 *
 * @api
 */
final class OrderRefused extends \RuntimeException
{
    /**
     * @param string $reason a sentence for editors, such as "Article TS-1 does not exist."
     */
    public function __construct(string $reason, ?\Throwable $previous = null)
    {
        parent::__construct($reason, 0, $previous);
    }
}
