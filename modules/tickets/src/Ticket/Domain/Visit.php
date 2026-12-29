<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Symfony\Component\Uid\Uuid;

/**
 * Somebody shows a ticket.
 *
 * @internal
 */
final readonly class Visit
{
    public string $id;

    /**
     * @param string      $day    the evening it is, also after midnight, such as `2027-05-18`
     * @param string|null $id     from the phone, so a visit that is sent twice counts once
     * @param bool        $anyway the person at the door lets them in whatever the ticket says
     * @param bool        $out    they go, where that is looked at
     */
    public function __construct(
        public \DateTimeImmutable $at,
        public string $day,
        public ?string $by = null,
        ?string $id = null,
        public bool $anyway = false,
        public bool $out = false,
    ) {
        $this->id = $id !== null && Uuid::isValid($id) ? $id : Uuid::v7()->toRfc4122();
    }
}
