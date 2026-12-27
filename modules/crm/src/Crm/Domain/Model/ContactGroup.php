<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * People who meet conditions now. Nobody is added by hand: who is in it changes with what people do.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_contact_groups')]
final class ContactGroup
{
    public const int MAX_NAME_LENGTH = 100;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'name', length: self::MAX_NAME_LENGTH)]
    private string $name;

    /**
     * @var array<string, mixed>
     */
    #[ORM\Column(name: 'conditions', type: Types::JSON)]
    private array $conditions;

    /**
     * @param array<string, mixed> $conditions
     */
    public function __construct(string $name, array $conditions)
    {
        $this->id = Uuid::v7()->toRfc4122();
        $this->change($name, $conditions);
    }

    /**
     * @param array<string, mixed> $conditions what an editor filled in, by the keys of the conditions
     */
    public function change(string $name, array $conditions): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('A group has a name of 1 to %d characters.', self::MAX_NAME_LENGTH));
        }
        $this->name = $name;
        $this->conditions = $conditions;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function getConditions(): array
    {
        return $this->conditions;
    }
}
