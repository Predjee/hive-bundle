<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Says something on an order whose goods still have to go out, such as what a warehouse could not find. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface FulfilmentRemarkInterface
{
    /**
     * @return string|null a sentence or two in this language of the admin; null when there is nothing to say
     */
    public function remarkOn(string $orderId, string $locale): ?string;
}
