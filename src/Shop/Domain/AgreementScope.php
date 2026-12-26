<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * What a price agreement is about.
 *
 * @internal
 */
enum AgreementScope: string
{
    case Everything = 'everything';

    case Collections = 'collections';

    case Products = 'products';
}
