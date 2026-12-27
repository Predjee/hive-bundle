<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Login;

use Yiggle\Hive\Crm\Application\People\Person;

/**
 * @internal
 */
interface LoginMailerInterface
{
    public function send(string $email, Person $person, string $url, string $site, string $locale): void;
}
