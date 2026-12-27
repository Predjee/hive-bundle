<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * What visitors get of a form: nothing, its steps as they are, or its steps of an earlier moment while changes wait.
 *
 * @internal
 */
trait GoesLive
{
    #[ORM\Column(name: 'published', type: 'boolean', options: [
        'default' => true,
    ])]
    private bool $published = true;

    /**
     * The steps hold changes visitors do not see yet: they get the last version that went live.
     */
    #[ORM\Column(name: 'changes_waiting', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $changesWaiting = false;

    /**
     * Of a copy with the questions of another moment: the form itself.
     */
    private ?self $original = null;

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function publish(): void
    {
        $this->published = true;
    }

    public function unpublish(): void
    {
        $this->published = false;
        $this->changesWaiting = false;
    }

    /**
     * Until they are released, what changes in the steps stays hidden from visitors.
     */
    public function holdChanges(): void
    {
        $this->changesWaiting = $this->published;
    }

    public function releaseChanges(): void
    {
        $this->changesWaiting = false;
    }

    public function hasChangesWaiting(): bool
    {
        return $this->changesWaiting;
    }

    public function copyOf(self $original): self
    {
        $this->original = $original->original();

        return $this;
    }

    /**
     * What other records relate to: a copy is never stored.
     */
    public function original(): self
    {
        return $this->original ?? $this;
    }
}
