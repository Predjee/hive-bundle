<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

/**
 * Who said the goods come back.
 *
 * @internal
 */
enum ReturnOrigin: string
{
    case Customer = 'customer';

    /**
     * The customer withdrew from the purchase with the form for that.
     */
    case Withdrawal = 'withdrawal';

    case Editor = 'editor';
}
