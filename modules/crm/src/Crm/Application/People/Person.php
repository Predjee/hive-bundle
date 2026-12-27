<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * A contact as the bundle shows it.
 *
 * @api
 */
final readonly class Person
{
    public const int MAX_ID_LENGTH = 64;

    /**
     * @param string|null $url where editors open the contact: a web address, or a path in the admin that starts with `#/`
     * @param string|null $email tells two people with one name apart
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $url = null,
        public ?string $email = null,
    ) {
        if ($id === '' || \strlen($id) > self::MAX_ID_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('The id of a contact has 1 to %d characters.', self::MAX_ID_LENGTH));
        }
    }
}
