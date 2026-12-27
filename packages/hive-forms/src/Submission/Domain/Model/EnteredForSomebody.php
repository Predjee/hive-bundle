<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * @internal
 */
trait EnteredForSomebody
{
    /**
     * The user id of the editor who filled it in for somebody else.
     */
    #[ORM\Column(name: 'entered_by', type: 'integer', nullable: true)]
    private ?int $enteredBy = null;

    public function getEnteredBy(): ?int
    {
        return $this->enteredBy;
    }

    public function enteredFor(int $editor): void
    {
        $this->enteredBy = $editor;
    }
}
