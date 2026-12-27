<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * What somebody said about themselves in a form. Names are empty when the form did not ask them.
 *
 * @api
 */
final readonly class NewPerson
{
    public function __construct(
        public string $email,
        public string $firstName = '',
        public string $lastName = '',
    ) {
    }

    /**
     * The address when there is no name.
     */
    public function name(): string
    {
        $name = trim($this->firstName . ' ' . $this->lastName);

        return $name === '' ? $this->email : $name;
    }
}
